<?php
$pageTitle = 'Modules Management';
$pageSubtitle = 'Manage department modules and assignments';

require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$tab = $_GET['tab'] ?? 'modules';

// Ensure room_id column allows NULL (one-time fix)
try {
    $db->query("ALTER TABLE module_assignments MODIFY COLUMN room_id INT(11) NULL");
} catch (Exception $e) {
    // Column might already be nullable or table doesn't exist - ignore
}

// Handle POST before header
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start();
    require_once '../includes/header.php';
    
    // Initialize security properly
    $hodSecurity = null;
    $departmentId = null;
    
    try {
        require_once '../../classes/HoDSecurity.php';
        $hodSecurity = new HoDSecurity();
        $departmentId = $hodSecurity->getDepartmentId();
    } catch (Exception $e) {
        error_log("HoDSecurity Error in POST: " . $e->getMessage());
        // Try to get department ID from user directly
        $user = $db->fetchRow("SELECT department_id FROM lecturers WHERE user_id = ?", [$_SESSION['user_id']]);
        if ($user) {
            $departmentId = $user['department_id'];
        }
    }
    
    ob_end_clean();
    
    // Handle delete module
    if ($action === 'delete' && isset($_POST['module_id'])) {
        $moduleId = (int)$_POST['module_id'];
        
        // Validate department ownership
        if ($hodSecurity && !$hodSecurity->validateDepartmentResource('module', $moduleId)) {
            $_SESSION['toast_message'] = 'Access denied: This module does not belong to your department';
            $_SESSION['toast_type'] = 'error';
            header('Location: modules.php');
            exit;
        }
        
        try {
            // Check if module has assignments
            $assignmentCount = $db->count('module_assignments', 'module_id = ?', [$moduleId]);
            if ($assignmentCount > 0) {
                $_SESSION['toast_message'] = 'Cannot delete module because it has ' . $assignmentCount . ' assignments';
                $_SESSION['toast_type'] = 'error';
                header('Location: modules.php');
                exit;
            }
            
            $db->delete('modules', 'id = ?', [$moduleId]);
            $_SESSION['toast_message'] = 'Module deleted successfully';
            $_SESSION['toast_type'] = 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error deleting module: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: modules.php');
        exit;
    }
    
    // Handle add/edit module
    if (($action === 'add' || $action === 'edit') && isset($_POST['name'])) {
        try {
            $data = [
                'name' => sanitize($_POST['name']),
                'code' => strtoupper(sanitize($_POST['code'])),
                'description' => $_POST['description'] ?? '', // Keep HTML for rich text
                'credits' => (int)$_POST['credits'],
                'semester' => sanitize($_POST['semester']),
                'academic_year' => sanitize($_POST['academic_year']),
                'faculty_id' => $hodSecurity->getDepartmentData()['faculty_id'],
                'department_id' => $departmentId,
                'status' => sanitize($_POST['status'])
            ];
            
            if ($action === 'add') {
                $data['created_at'] = date('Y-m-d H:i:s');
                if ($db->insert('modules', $data)) {
                    $_SESSION['toast_message'] = 'Module created successfully';
                    $_SESSION['toast_type'] = 'success';
                }
            } elseif ($action === 'edit' && isset($_POST['module_id'])) {
                $moduleId = (int)$_POST['module_id'];
                
                // Validate department ownership
                if (!$hodSecurity->validateDepartmentResource('module', $moduleId)) {
                    $_SESSION['toast_message'] = 'Access denied';
                    $_SESSION['toast_type'] = 'error';
                    header('Location: modules.php');
                    exit;
                }
                
                $data['updated_at'] = date('Y-m-d H:i:s');
                if ($db->update('modules', $data, 'id = ?', [$moduleId])) {
                    $_SESSION['toast_message'] = 'Module updated successfully';
                    $_SESSION['toast_type'] = 'success';
                }
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: modules.php');
        exit;
    }
    
    // Handle delete assignment
    if ($action === 'delete_assignment' && isset($_POST['assignment_id'])) {
        $assignmentId = (int)$_POST['assignment_id'];
        
        try {
            // Validate department ownership via module
            $assignment = $db->fetchRow("
                SELECT ma.*, m.department_id, m.code as module_code, m.name as module_name,
                       c.name as class_name, CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                FROM module_assignments ma
                JOIN modules m ON ma.module_id = m.id
                JOIN classes c ON ma.class_id = c.id
                JOIN lecturers l ON ma.teacher_id = l.id
                JOIN users u ON l.user_id = u.id
                WHERE ma.id = ?
            ", [$assignmentId]);
            
            if (!$assignment || $assignment['department_id'] != $departmentId) {
                $_SESSION['toast_message'] = 'Access denied';
                $_SESSION['toast_type'] = 'error';
                header('Location: modules.php?tab=assignments');
                exit;
            }
            
            // Delete ALL assignments for this module-class-lecturer combination (all days)
            $deletedCount = $db->delete('module_assignments', 
                'module_id = ? AND class_id = ? AND teacher_id = ? AND status = ?', 
                [$assignment['module_id'], $assignment['class_id'], $assignment['teacher_id'], 'active']
            );
            
            // Update all related database tables
            $updatesMade = [];
            
            // 1. Delete timetable entries
            try {
                $timetableDeleted = $db->delete('timetables', 
                    'module_id = ? AND class_id = ? AND teacher_id = ?', 
                    [$assignment['module_id'], $assignment['class_id'], $assignment['teacher_id']]
                );
                if ($timetableDeleted > 0) {
                    $updatesMade[] = "timetables: {$timetableDeleted}";
                }
            } catch (Exception $e) {
                error_log("Error deleting timetables: " . $e->getMessage());
            }
            
            // 2. Delete class assignments
            try {
                $classAssignDeleted = $db->delete('class_assignments', 
                    'module_id = ? AND class_id = ?', 
                    [$assignment['module_id'], $assignment['class_id']]
                );
                if ($classAssignDeleted > 0) {
                    $updatesMade[] = "class_assignments: {$classAssignDeleted}";
                }
            } catch (Exception $e) {
                error_log("Error deleting class_assignments: " . $e->getMessage());
            }
            
            // 3. Delete class_modules entries
            try {
                $classModulesDeleted = $db->delete('class_modules', 
                    'module_id = ? AND class_id = ?', 
                    [$assignment['module_id'], $assignment['class_id']]
                );
                if ($classModulesDeleted > 0) {
                    $updatesMade[] = "class_modules: {$classModulesDeleted}";
                }
            } catch (Exception $e) {
                error_log("Error deleting class_modules: " . $e->getMessage());
            }
            
            // 4. Delete lecturer_modules entries
            try {
                $lecturerModulesDeleted = $db->delete('lecturer_modules', 
                    'module_id = ? AND lecturer_id = ?', 
                    [$assignment['module_id'], $assignment['teacher_id']]
                );
                if ($lecturerModulesDeleted > 0) {
                    $updatesMade[] = "lecturer_modules: {$lecturerModulesDeleted}";
                }
            } catch (Exception $e) {
                error_log("Error deleting lecturer_modules: " . $e->getMessage());
            }
            
            // 5. Delete staff_assignments entries (if exists)
            try {
                $staffAssignDeleted = $db->delete('staff_assignments', 
                    'module_id = ? AND class_id = ? AND staff_id = ?', 
                    [$assignment['module_id'], $assignment['class_id'], $assignment['teacher_id']]
                );
                if ($staffAssignDeleted > 0) {
                    $updatesMade[] = "staff_assignments: {$staffAssignDeleted}";
                }
            } catch (Exception $e) {
                error_log("Error deleting staff_assignments: " . $e->getMessage());
            }
            
            // 6. Update lecturer workload (decrement)
            try {
                $db->query(
                    "UPDATE lecturers SET current_modules = GREATEST(0, current_modules - 1) WHERE id = ?",
                    [$assignment['teacher_id']]
                );
                $updatesMade[] = "lecturer_workload: updated";
            } catch (Exception $e) {
                error_log("Error updating lecturer workload: " . $e->getMessage());
            }
            
            // 7. Update class module count (decrement)
            try {
                $db->query(
                    "UPDATE classes SET module_count = GREATEST(0, module_count - 1) WHERE id = ?",
                    [$assignment['class_id']]
                );
                $updatesMade[] = "class_module_count: updated";
            } catch (Exception $e) {
                error_log("Error updating class module count: " . $e->getMessage());
            }
            
            // 8. Delete any exam schedules related to this assignment
            try {
                $examDeleted = $db->delete('exam_schedules', 
                    'module_id = ? AND class_id = ?', 
                    [$assignment['module_id'], $assignment['class_id']]
                );
                if ($examDeleted > 0) {
                    $updatesMade[] = "exam_schedules: {$examDeleted}";
                }
            } catch (Exception $e) {
                error_log("Error deleting exam_schedules: " . $e->getMessage());
            }
            
            // 9. Delete any attendance records
            try {
                $attendanceDeleted = $db->delete('attendance', 
                    'module_id = ? AND class_id = ?', 
                    [$assignment['module_id'], $assignment['class_id']]
                );
                if ($attendanceDeleted > 0) {
                    $updatesMade[] = "attendance: {$attendanceDeleted}";
                }
            } catch (Exception $e) {
                error_log("Error deleting attendance: " . $e->getMessage());
            }
            
            // Create detailed success message
            $updateDetails = !empty($updatesMade) ? " (Updated: " . implode(", ", $updatesMade) . ")" : "";
            $_SESSION['toast_message'] = "Deleted {$deletedCount} assignment(s) for module: {$assignment['module_code']} - {$assignment['module_name']}{$updateDetails}";
            $_SESSION['toast_type'] = 'success';
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: modules.php?tab=assignments');
        exit;
    }
    
    // Handle add assignment
    if ($action === 'assign' && isset($_POST['module_id'], $_POST['class_id'], $_POST['teacher_id'])) {
        try {
            $moduleId = (int)$_POST['module_id'];
            $classId = (int)$_POST['class_id'];
            $teacherId = (int)$_POST['teacher_id'];
            $roomId = !empty($_POST['room_id']) ? (int)$_POST['room_id'] : null;
            $daysOfWeek = $_POST['days_of_week'] ?? []; // Now an array
            $startTime = sanitize($_POST['start_time']);
            $endTime = sanitize($_POST['end_time']);
            $category = sanitize($_POST['category'] ?? 'day');
            $startDate = sanitize($_POST['start_date'] ?? date('Y-m-d'));
            $endDate = sanitize($_POST['end_date'] ?? date('Y-m-d', strtotime('+3 months')));

            // Validate days were selected
            if (empty($daysOfWeek)) {
                $_SESSION['toast_message'] = 'Please select at least one day of the week';
                $_SESSION['toast_type'] = 'error';
                header('Location: modules.php?tab=assignments');
                exit;
            }

            // Validate all resources belong to department
            if ($hodSecurity && (!$hodSecurity->validateDepartmentResource('module', $moduleId) ||
                !$hodSecurity->validateDepartmentResource('class', $classId) ||
                !$hodSecurity->validateDepartmentResource('lecturer', $teacherId))) {
                $_SESSION['toast_message'] = 'Access denied: Invalid resource selection';
                $_SESSION['toast_type'] = 'error';
                header('Location: modules.php?tab=assignments');
                exit;
            }

            $assignmentCreated = false;
            $conflictFound = false;

            // Process each selected day of week
            foreach ($daysOfWeek as $dayOfWeek) {
                $dayOfWeek = sanitize($dayOfWeek);

                // Check if assignment already exists for this class, day and time slot (regardless of module)
                $existingSlot = $db->fetchRow("
                    SELECT ma.id, m.name as module_name FROM module_assignments ma
                    JOIN modules m ON ma.module_id = m.id
                    WHERE ma.class_id = ? AND ma.day_of_week = ? AND ma.status = 'active'
                    AND (
                        (ma.start_time <= ? AND ma.end_time > ?) OR
                        (ma.start_time < ? AND ma.end_time >= ?) OR
                        (ma.start_time >= ? AND ma.end_time <= ?)
                    )
                ", [$classId, $dayOfWeek, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);

                if ($existingSlot) {
                    $_SESSION['toast_message'] = 'Time slot conflict on ' . ucfirst($dayOfWeek) . ': ' . $startTime . '-' . $endTime . ' is already assigned to "' . $existingSlot['module_name'] . '"';
                    $_SESSION['toast_type'] = 'warning';
                    $conflictFound = true;
                    continue;
                }
                
                // Check if same module already assigned to this class on this day
                $existing = $db->fetchRow("
                    SELECT id FROM module_assignments
                    WHERE module_id = ? AND class_id = ? AND day_of_week = ?
                    AND status = 'active'
                ", [$moduleId, $classId, $dayOfWeek]);

                if ($existing) {
                    $_SESSION['toast_message'] = 'This module is already assigned to this class on ' . ucfirst($dayOfWeek);
                    $_SESSION['toast_type'] = 'warning';
                    continue;
                }

                // Check for room conflicts if room is selected
                if ($roomId) {
                    $roomConflict = $db->fetchRow("
                        SELECT ma.id FROM module_assignments ma
                        WHERE ma.room_id = ? AND ma.day_of_week = ?
                        AND ma.status = 'active'
                        AND (
                            (ma.start_time <= ? AND ma.end_time > ?) OR
                            (ma.start_time < ? AND ma.end_time >= ?) OR
                            (ma.start_time >= ? AND ma.end_time <= ?)
                        )
                    ", [$roomId, $dayOfWeek, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);

                    if ($roomConflict) {
                        $_SESSION['toast_message'] = 'Room conflict on ' . ucfirst($dayOfWeek) . ' during this time slot';
                        $_SESSION['toast_type'] = 'warning';
                        $conflictFound = true;
                        continue;
                    }
                }

                // Create module assignment
                $data = [
                    'module_id' => $moduleId,
                    'class_id' => $classId,
                    'teacher_id' => $teacherId,
                    'room_id' => $roomId,
                    'day_of_week' => $dayOfWeek,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'academic_year' => sanitize($_POST['academic_year']),
                    'semester' => (int)$_POST['semester'],
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ];

                if ($db->insert('module_assignments', $data)) {
                    $assignmentId = $db->lastInsertId();
                    $assignmentCreated = true;

                    // Fetch class faculty/department for related inserts
                    $classInfo = $db->fetchRow("SELECT faculty_id, department_id FROM classes WHERE id = ?", [$classId]);
                    $facultyId = $classInfo['faculty_id'] ?? null;
                    $departmentId = $classInfo['department_id'] ?? null;

                    // Ensure lecturer_modules entry exists
                    $lmExists = $db->fetchRow("SELECT id FROM lecturer_modules WHERE lecturer_id = ? AND module_id = ? AND academic_year = ? AND semester = ?", [$teacherId, $moduleId, sanitize($_POST['academic_year']), (int)$_POST['semester']]);
                    if (!$lmExists && $teacherId) {
                        $db->insert('lecturer_modules', [
                            'lecturer_id' => $teacherId,
                            'module_id' => $moduleId,
                            'academic_year' => sanitize($_POST['academic_year']),
                            'semester' => (int)$_POST['semester'],
                            'status' => 'active',
                            'assigned_date' => $startDate,
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }

                    // Ensure class_modules entry exists
                    $cmExists = $db->fetchRow("SELECT id FROM class_modules WHERE class_id = ? AND module_id = ? AND academic_year = ? AND semester = ?", [$classId, $moduleId, sanitize($_POST['academic_year']), (int)$_POST['semester']]);
                    if (!$cmExists) {
                        $db->insert('class_modules', [
                            'class_id' => $classId,
                            'module_id' => $moduleId,
                            'lecturer_id' => $teacherId,
                            'academic_year' => sanitize($_POST['academic_year']),
                            'semester' => (int)$_POST['semester'],
                            'status' => 'active',
                            'assigned_date' => $startDate,
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }

                    // Ensure staff_assignments entry exists for this lecturer and class
                    if ($teacherId) {
                        // Fetch lecturer's user_id
                        $lecturerUser = $db->fetchRow("SELECT user_id FROM lecturers WHERE id = ?", [$teacherId]);
                        if ($lecturerUser) {
                            $lecturerUserId = $lecturerUser['user_id'];
                            $saExists = $db->fetchRow("SELECT id FROM staff_assignments WHERE user_id = ? AND scope_type = 'class' AND scope_id = ? AND role = 'lecturer'", [$lecturerUserId, $classId]);
                            if (!$saExists) {
                                $db->insert('staff_assignments', [
                                    'user_id' => $lecturerUserId,
                                    'scope_type' => 'class',
                                    'scope_id' => $classId,
                                    'role' => 'lecturer',
                                    'created_at' => date('Y-m-d H:i:s')
                                ]);
                            }
                        }
                    }

                    // Automatically create timetable entries for each date in range
                    $currentDate = new DateTime($startDate);
                    $endDateObj = new DateTime($endDate);
                    $dayNumMap = [
                        'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
                        'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7
                    ];
                    $dayNum = $dayNumMap[$dayOfWeek] ?? 1;

                    while ($currentDate <= $endDateObj) {
                        if ($currentDate->format('N') == $dayNum) {
                            $scheduleDate = $currentDate->format('Y-m-d');
                            
                            // Check if timetable entry already exists for this class, date, and time
                            $existingTimetable = $db->fetchRow("
                                SELECT id FROM timetables 
                                WHERE class_id = ? AND schedule_date = ? AND start_time = ? AND end_time = ?
                            ", [$classId, $scheduleDate, $startTime, $endTime]);
                            
                            if (!$existingTimetable) {
                                $timetableData = [
                                    'class_id' => $classId,
                                    'module_id' => $moduleId,
                                    'lecturer_id' => $teacherId,
                                    'room_id' => $roomId,
                                    'day_of_week' => $dayNum,
                                    'schedule_date' => $scheduleDate,
                                    'start_time' => $startTime,
                                    'end_time' => $endTime,
                                    'category' => $category,
                                    'academic_year' => sanitize($_POST['academic_year']),
                                    'semester' => (int)$_POST['semester'],
                                    'status' => 'active',
                                    'created_at' => date('Y-m-d H:i:s')
                                ];

                                $db->insert('timetables', $timetableData);
                            }
                            
                            // Check if class_assignments entry already exists
                            $existingClassAssignment = $db->fetchRow("
                                SELECT id FROM class_assignments 
                                WHERE class_id = ? AND module_id = ? AND assignment_date = ? AND time_slot = ?
                            ", [$classId, $moduleId, $scheduleDate, $startTime . ' - ' . $endTime]);
                            
                            if (!$existingClassAssignment) {
                                $db->insert('class_assignments', [
                                    'faculty_id' => $facultyId,
                                    'department_id' => $departmentId,
                                    'class_id' => $classId,
                                    'module_id' => $moduleId,
                                    'time_slot' => $startTime . ' - ' . $endTime,
                                    'assignment_date' => $scheduleDate,
                                    'lecturer_id' => $teacherId,
                                    'academic_year' => sanitize($_POST['academic_year']),
                                    'semester' => (int)$_POST['semester'],
                                    'status' => 'active',
                                    'created_at' => date('Y-m-d H:i:s')
                                ]);
                            }
                        }
                        $currentDate->modify('+1 day');
                    }
                }
            }

            if ($assignmentCreated) {
                $_SESSION['toast_message'] = 'Module assigned successfully and timetable updated for all dates';
                $_SESSION['toast_type'] = 'success';
            } else {
                $_SESSION['toast_message'] = 'No assignments could be created';
                $_SESSION['toast_type'] = 'error';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: modules.php?tab=assignments');
        exit;
    }
}

// Handle GET request for AJAX assignment retrieval
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_assignment' && isset($_GET['id'])) {
    // Disable error display for AJAX responses
    error_reporting(0);
    ini_set('display_errors', 0);

    // Clean any output and set JSON header immediately
    while (ob_get_level()) ob_end_clean();
    ob_start();

    require_once '../../config/config.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check authentication for AJAX
    if (!isset($_SESSION['user_id'])) {
        ob_end_clean();
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        exit;
    }

    $db = new Database();
    
    // Try to get department ID without HoDSecurity first
    $departmentId = null;
    try {
        require_once '../../classes/HoDSecurity.php';
        $hodSecurity = new HoDSecurity();
        $departmentId = $hodSecurity->getDepartmentId();
    } catch (Exception $e) {
        error_log("HoDSecurity Error: " . $e->getMessage());
        // Try to get department ID from user directly
        $user = $db->fetchRow("SELECT department_id FROM lecturers WHERE user_id = ?", [$_SESSION['user_id']]);
        if ($user) {
            $departmentId = $user['department_id'];
        }
    }

    $assignmentId = (int)$_GET['id'];

    // Clean buffer and set JSON header
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');

    try {
        // Get the primary assignment
        $assignment = $db->fetchRow("
            SELECT ma.*, m.code as module_code, m.name as module_name, m.department_id,
                   c.name as class_name, CONCAT(u.first_name, ' ', u.last_name) as teacher_name
            FROM module_assignments ma
            JOIN modules m ON ma.module_id = m.id
            JOIN classes c ON ma.class_id = c.id
            JOIN lecturers l ON ma.teacher_id = l.id
            JOIN users u ON l.user_id = u.id
            WHERE ma.id = ?
        ", [$assignmentId]);

        if (!$assignment) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Assignment not found']);
            exit;
        }

        if ($assignment['department_id'] != $departmentId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }

        // Get all related assignments (same module, class, lecturer, time slot)
        $relatedAssignments = $db->fetchAll("
            SELECT day_of_week, start_time, end_time, start_date, end_date, room_id, academic_year, semester
            FROM module_assignments
            WHERE module_id = ? AND class_id = ? AND teacher_id = ?
            AND start_time = ? AND end_time = ? AND status = 'active'
            ORDER BY FIELD(day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday')
        ", [$assignment['module_id'], $assignment['class_id'], $assignment['teacher_id'], 
            $assignment['start_time'], $assignment['end_time']]);

        // Add the days array to the assignment data
        $daysOfWeek = [];
        foreach ($relatedAssignments as $ra) {
            $daysOfWeek[] = $ra['day_of_week'];
        }
        $assignment['days_of_week'] = $daysOfWeek;
        $assignment['related_assignments'] = $relatedAssignments;

        http_response_code(200);
        echo json_encode(['success' => true, 'data' => $assignment]);
        exit;
    } catch (Exception $e) {
        error_log("Get Assignment API Error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Handle POST request to edit assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit_assignment' && isset($_POST['assignment_id'])) {
    ob_start();
    require_once '../includes/header.php';
    $departmentId = $hodSecurity->getDepartmentId();
    ob_end_clean();
    
    $assignmentId = (int)$_POST['assignment_id'];
    
    try {
        // Validate department ownership
        $assignment = $db->fetchRow("
            SELECT ma.*, m.department_id
            FROM module_assignments ma
            JOIN modules m ON ma.module_id = m.id
            WHERE ma.id = ?
        ", [$assignmentId]);
        
        if (!$assignment || $assignment['department_id'] != $departmentId) {
            $_SESSION['toast_message'] = 'Access denied';
            $_SESSION['toast_type'] = 'error';
            header('Location: modules.php?tab=assignments');
            exit;
        }
        
        $daysOfWeek = $_POST['days_of_week'] ?? [];
        $roomId = !empty($_POST['room_id']) ? (int)$_POST['room_id'] : null;
        
        // Validate days were selected
        if (empty($daysOfWeek)) {
            $_SESSION['toast_message'] = 'Please select at least one day of the week';
            $_SESSION['toast_type'] = 'error';
            header('Location: modules.php?tab=assignments');
            exit;
        }

        // Get the original assignment details
        $originalAssignment = $assignment;
        
        // Get all related assignments (same module, class, lecturer) regardless of time slot
        // This ensures we delete all assignments when time slot changes
        $allRelatedAssignments = $db->fetchAll("
            SELECT id, day_of_week FROM module_assignments
            WHERE module_id = ? AND class_id = ? AND teacher_id = ?
            AND status = 'active'
        ", [$originalAssignment['module_id'], $originalAssignment['class_id'], $originalAssignment['teacher_id']]);
        
        // Delete ALL related assignments
        foreach ($allRelatedAssignments as $related) {
            $db->delete('module_assignments', 'id = ?', [$related['id']]);
            
            // Delete old timetable entries for each day
            $dayNumMap = [
                'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
                'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7
            ];
            $dayNum = $dayNumMap[$related['day_of_week']] ?? 1;
            
            $db->delete('timetables', 'module_id = ? AND class_id = ? AND day_of_week = ?', [
                $originalAssignment['module_id'], 
                $originalAssignment['class_id'], 
                $dayNum
            ]);
        }
        
        // Delete all old class_assignments for this module-class combination
        $db->delete('class_assignments', 'module_id = ? AND class_id = ?', [
            $originalAssignment['module_id'], 
            $originalAssignment['class_id']
        ]);
        
        $assignmentCreated = false;
        $conflictFound = false;
        
        // Process each selected day of week (similar to create assignment)
        foreach ($daysOfWeek as $dayOfWeek) {
            $dayOfWeek = sanitize($dayOfWeek);

            // Check if another module is already assigned to this class at this time slot
            $startTime = sanitize($_POST['start_time']);
            $endTime = sanitize($_POST['end_time']);
            
            $existingSlot = $db->fetchRow("
                SELECT ma.id, m.name as module_name FROM module_assignments ma
                JOIN modules m ON ma.module_id = m.id
                WHERE ma.class_id = ? AND ma.day_of_week = ? AND ma.status = 'active'
                AND ma.module_id != ?
                AND (
                    (ma.start_time <= ? AND ma.end_time > ?) OR
                    (ma.start_time < ? AND ma.end_time >= ?) OR
                    (ma.start_time >= ? AND ma.end_time <= ?)
                )
            ", [$originalAssignment['class_id'], $dayOfWeek, $originalAssignment['module_id'], $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);

            if ($existingSlot) {
                $_SESSION['toast_message'] = 'Time slot conflict on ' . ucfirst($dayOfWeek) . ': ' . $startTime . '-' . $endTime . ' is already assigned to "' . $existingSlot['module_name'] . '"';
                $_SESSION['toast_type'] = 'warning';
                $conflictFound = true;
                continue;
            }

            // Check for room conflicts if room is selected
            $roomId = !empty($_POST['room_id']) ? (int)$_POST['room_id'] : null;
            if ($roomId) {
                $roomConflict = $db->fetchRow("
                    SELECT ma.id FROM module_assignments ma
                    WHERE ma.room_id = ? AND ma.day_of_week = ?
                    AND ma.status = 'active'
                    AND (
                        (ma.start_time <= ? AND ma.end_time > ?) OR
                        (ma.start_time < ? AND ma.end_time >= ?) OR
                        (ma.start_time >= ? AND ma.end_time <= ?)
                    )
                ", [$roomId, $dayOfWeek, sanitize($_POST['start_time']), sanitize($_POST['start_time']), sanitize($_POST['end_time']), sanitize($_POST['end_time']), sanitize($_POST['start_time']), sanitize($_POST['end_time'])]);

                if ($roomConflict) {
                    $_SESSION['toast_message'] = 'Room conflict on ' . ucfirst($dayOfWeek) . ' during this time slot';
                    $_SESSION['toast_type'] = 'warning';
                    $conflictFound = true;
                    continue;
                }
            }

            // Create new module assignment for this day
            $data = [
                'module_id' => $originalAssignment['module_id'],
                'class_id' => $originalAssignment['class_id'],
                'teacher_id' => (int)$_POST['teacher_id'],
                'room_id' => $roomId,
                'day_of_week' => $dayOfWeek,
                'start_time' => sanitize($_POST['start_time']),
                'end_time' => sanitize($_POST['end_time']),
                'start_date' => sanitize($_POST['start_date']),
                'end_date' => sanitize($_POST['end_date']),
                'academic_year' => sanitize($_POST['academic_year']),
                'semester' => (int)$_POST['semester'],
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ];

            if ($db->insert('module_assignments', $data)) {
                $newAssignmentId = $db->lastInsertId();
                $assignmentCreated = true;

                // Fetch class faculty/department for related inserts
                $classInfo = $db->fetchRow("SELECT faculty_id, department_id FROM classes WHERE id = ?", [$originalAssignment['class_id']]);
                $facultyId = $classInfo['faculty_id'] ?? null;
                $departmentId = $classInfo['department_id'] ?? null;

                // Ensure lecturer_modules entry exists
                $lmExists = $db->fetchRow("SELECT id FROM lecturer_modules WHERE lecturer_id = ? AND module_id = ? AND academic_year = ? AND semester = ?", [(int)$_POST['teacher_id'], $originalAssignment['module_id'], sanitize($_POST['academic_year']), (int)$_POST['semester']]);
                if (!$lmExists && (int)$_POST['teacher_id']) {
                    $db->insert('lecturer_modules', [
                        'lecturer_id' => (int)$_POST['teacher_id'],
                        'module_id' => $originalAssignment['module_id'],
                        'academic_year' => sanitize($_POST['academic_year']),
                        'semester' => (int)$_POST['semester'],
                        'status' => 'active',
                        'assigned_date' => sanitize($_POST['start_date']),
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }

                // Ensure class_modules entry exists
                $cmExists = $db->fetchRow("SELECT id FROM class_modules WHERE class_id = ? AND module_id = ? AND academic_year = ? AND semester = ?", [$originalAssignment['class_id'], $originalAssignment['module_id'], sanitize($_POST['academic_year']), (int)$_POST['semester']]);
                if (!$cmExists) {
                    $db->insert('class_modules', [
                        'class_id' => $originalAssignment['class_id'],
                        'module_id' => $originalAssignment['module_id'],
                        'lecturer_id' => (int)$_POST['teacher_id'],
                        'academic_year' => sanitize($_POST['academic_year']),
                        'semester' => (int)$_POST['semester'],
                        'status' => 'active',
                        'assigned_date' => sanitize($_POST['start_date']),
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }

                
                // Create new timetable entries for this date range
                $currentDate = new DateTime(sanitize($_POST['start_date']));
                $endDateObj = new DateTime(sanitize($_POST['end_date']));
                $dayNumMap = [
                    'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
                    'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7
                ];
                $dayNum = $dayNumMap[$dayOfWeek] ?? 1;
                $category = sanitize($_POST['category'] ?? 'day');

                while ($currentDate <= $endDateObj) {
                    if ($currentDate->format('N') == $dayNum) {
                        $scheduleDate = $currentDate->format('Y-m-d');
                        $timeSlot = sanitize($_POST['start_time']) . ' - ' . sanitize($_POST['end_time']);
                        
                        // Check if timetable entry already exists
                        $existingTimetable = $db->fetchRow("
                            SELECT id FROM timetables 
                            WHERE class_id = ? AND schedule_date = ? AND start_time = ? AND end_time = ?
                        ", [$originalAssignment['class_id'], $scheduleDate, sanitize($_POST['start_time']), sanitize($_POST['end_time'])]);
                        
                        if (!$existingTimetable) {
                            $timetableData = [
                                'class_id' => $originalAssignment['class_id'],
                                'module_id' => $originalAssignment['module_id'],
                                'lecturer_id' => (int)$_POST['teacher_id'],
                                'room_id' => $roomId,
                                'day_of_week' => $dayNum,
                                'schedule_date' => $scheduleDate,
                                'start_time' => sanitize($_POST['start_time']),
                                'end_time' => sanitize($_POST['end_time']),
                                'category' => $category,
                                'academic_year' => sanitize($_POST['academic_year']),
                                'semester' => (int)$_POST['semester'],
                                'status' => 'active',
                                'created_at' => date('Y-m-d H:i:s')
                            ];

                            $db->insert('timetables', $timetableData);
                        }
                        
                        // Check if class_assignments entry already exists
                        $existingClassAssignment = $db->fetchRow("
                            SELECT id FROM class_assignments 
                            WHERE class_id = ? AND module_id = ? AND assignment_date = ? AND time_slot = ?
                        ", [$originalAssignment['class_id'], $originalAssignment['module_id'], $scheduleDate, $timeSlot]);
                        
                        if (!$existingClassAssignment) {
                            $db->insert('class_assignments', [
                                'faculty_id' => $facultyId,
                                'department_id' => $departmentId,
                                'class_id' => $originalAssignment['class_id'],
                                'module_id' => $originalAssignment['module_id'],
                                'time_slot' => $timeSlot,
                                'assignment_date' => $scheduleDate,
                                'lecturer_id' => (int)$_POST['teacher_id'],
                                'academic_year' => sanitize($_POST['academic_year']),
                                'semester' => (int)$_POST['semester'],
                                'status' => 'active',
                                'created_at' => date('Y-m-d H:i:s')
                            ]);
                        }
                    }
                    $currentDate->modify('+1 day');
                }
            }
        }

        // Update staff_assignments for lecturer-class assignment
        $lecturerUser = $db->fetchRow("SELECT user_id FROM lecturers WHERE id = ?", [(int)$_POST['teacher_id']]);
        if ($lecturerUser) {
            $lecturerUserId = $lecturerUser['user_id'];
            $staffAssign = $db->fetchRow("SELECT id FROM staff_assignments WHERE user_id = ? AND scope_type = 'class' AND scope_id = ?", [$lecturerUserId, $originalAssignment['class_id']]);
            if ($staffAssign) {
                $db->update('staff_assignments', [
                    'role' => 'lecturer',
                    'updated_at' => date('Y-m-d H:i:s')
                ], 'id = ?', [$staffAssign['id']]);
            } else {
                $db->insert('staff_assignments', [
                    'user_id' => $lecturerUserId,
                    'scope_type' => 'class',
                    'scope_id' => $originalAssignment['class_id'],
                    'role' => 'lecturer',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }

        if ($assignmentCreated) {
            $daysRemoved = count($allRelatedAssignments) - count($daysOfWeek);
            $timeChanged = ($originalAssignment['start_time'] != sanitize($_POST['start_time']) || $originalAssignment['end_time'] != sanitize($_POST['end_time']));
            
            $message = 'Assignment updated successfully. ';
            if ($timeChanged) {
                $message .= 'Time slot changed to ' . sanitize($_POST['start_time']) . ' - ' . sanitize($_POST['end_time']) . '. ';
            }
            if ($daysRemoved > 0) {
                $message .= 'Removed ' . $daysRemoved . ' day(s) and added ' . count($daysOfWeek) . ' day(s).';
            } else {
                $message .= 'Updated for ' . count($daysOfWeek) . ' day(s).';
            }
            if ($conflictFound) {
                $message .= ' Some conflicts occurred (see warnings).';
                $_SESSION['toast_type'] = 'warning';
            } else {
                $_SESSION['toast_type'] = 'success';
            }
            $_SESSION['toast_message'] = $message;
        } else {
            $_SESSION['toast_message'] = 'No assignment updates could be completed due to conflicts';
            $_SESSION['toast_type'] = 'error';
        }
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error updating assignment: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
    }
    header('Location: modules.php?tab=assignments');
    exit;
}

// Load header normally
require_once '../includes/header.php';
$departmentId = $hodSecurity->getDepartmentId();
$departmentData = $hodSecurity->getDepartmentData();

// Get department modules
$modules = [];
$stats = [];
$assignments = [];
$classes = [];
$lecturers = [];

try {
    $modules = $db->fetchAll("
        SELECT m.*,
               d.name as department_name,
               COUNT(DISTINCT ma.id) as assignment_count
        FROM modules m
        LEFT JOIN departments d ON m.department_id = d.id
        LEFT JOIN module_assignments ma ON m.id = ma.module_id
        WHERE m.department_id = ?
        GROUP BY m.id
        ORDER BY m.name
    ", [$departmentId]);

    $stats = [
        'total' => count($modules),
        'active' => count(array_filter($modules, fn($m) => $m['status'] === 'active')),
        'inactive' => count(array_filter($modules, fn($m) => $m['status'] === 'inactive')),
        'assigned' => count(array_filter($modules, fn($m) => $m['assignment_count'] > 0))
    ];

    // Get assignments
    $assignments = $db->fetchAll("
        SELECT ma.module_id, m.code as module_code, m.name as module_name,
               ma.class_id, c.name as class_name,
               ma.teacher_id, CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
               ma.room_id, r.name as room_name, r.number as room_number,
               ma.start_time, ma.end_time, ma.start_date, ma.end_date, ma.academic_year, ma.semester,
               GROUP_CONCAT(DISTINCT ma.day_of_week ORDER BY FIELD(ma.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday')) as days,
               GROUP_CONCAT(ma.id) as assignment_ids,
               MIN(ma.id) as primary_id
        FROM module_assignments ma
        JOIN modules m ON ma.module_id = m.id
        JOIN classes c ON ma.class_id = c.id
        JOIN lecturers l ON ma.teacher_id = l.id
        JOIN users u ON l.user_id = u.id
        LEFT JOIN rooms r ON ma.room_id = r.id
        WHERE m.department_id = ?
        GROUP BY ma.module_id, ma.class_id, ma.teacher_id, ma.room_id, ma.start_time, ma.end_time, ma.start_date, ma.end_date, ma.academic_year, ma.semester
        ORDER BY m.name, c.name
    ", [$departmentId]);

    // Get classes for assignment form
    $classes = $db->fetchAll("
        SELECT id, name, code
        FROM classes
        WHERE department_id = ? AND status = 'active'
        ORDER BY name
    ", [$departmentId]);

    // Get lecturers for assignment form with their current modules
    $lecturers = $db->fetchAll("
        SELECT l.id,
               CONCAT(u.first_name, ' ', u.last_name) as name,
               GROUP_CONCAT(DISTINCT m.code ORDER BY m.code SEPARATOR ', ') as current_modules
        FROM lecturers l
        JOIN users u ON l.user_id = u.id
        LEFT JOIN module_assignments ma ON l.id = ma.teacher_id AND ma.status = 'active'
        LEFT JOIN modules m ON ma.module_id = m.id
        WHERE l.department_id = ? AND u.status = 'active'
        GROUP BY l.id, u.first_name, u.last_name
        ORDER BY u.first_name, u.last_name
    ", [$departmentId]);

    // Get all rooms (institution-wide)
    $rooms = $db->fetchAll("
        SELECT id, name, number, capacity, category, status
        FROM rooms
        WHERE status = 'active'
        ORDER BY name, number
    ");

    // Get time slots
    $timeSlots = $db->fetchAll("
        SELECT id, name, start_time, end_time, program_type, status
        FROM timetable_slots
        WHERE status = 'active'
        ORDER BY program_type, start_time
    ");
} catch (Exception $e) {
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'assigned' => 0];
    $rooms = [];
    $timeSlots = [];
}

// Get edit data if needed
$editModule = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $moduleId = (int)$_GET['id'];

    // Validate department ownership
    if (!$hodSecurity->validateDepartmentResource('module', $moduleId)) {
        $_SESSION['toast_message'] = 'Access denied';
        $_SESSION['toast_type'] = 'error';
        header('Location: modules.php');
        exit;
    }

    $editModule = $db->fetchRow("SELECT * FROM modules WHERE id = ? AND department_id = ?", [$moduleId, $departmentId]);
}

$currentYear = date('Y');
$academicYears = [
    ($currentYear - 1) . '/' . $currentYear,
    $currentYear . '/' . ($currentYear + 1),
    ($currentYear + 1) . '/' . ($currentYear + 2)
];
?>

<?php
$metricCards = [
    ['label' => 'Total Modules', 'value' => $stats['total'], 'icon' => 'fas fa-book'],
    ['label' => 'Active', 'value' => $stats['active'], 'icon' => 'fas fa-check-circle'],
    ['label' => 'Inactive', 'value' => $stats['inactive'], 'icon' => 'fas fa-times-circle'],
    ['label' => 'Assigned', 'value' => $stats['assigned'], 'icon' => 'fas fa-link']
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
        <a class="nav-link <?php echo $tab === 'modules' ? 'active' : ''; ?>"
           href="modules.php?tab=modules" role="tab">
            <i class="fas fa-book"></i> Module Management
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $tab === 'assignments' ? 'active' : ''; ?>"
           href="modules.php?tab=assignments" role="tab">
            <i class="fas fa-link"></i> Module Assignments
        </a>
    </li>
</ul>

<!-- Tab Content -->
<div class="tab-content">
    <!-- Modules Tab -->
    <div class="tab-pane fade <?php echo $tab === 'modules' ? 'show active' : ''; ?>" id="modules-tab">
        <?php if ($action === 'list' || $action === 'delete'): ?>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h1>Modules Management - <?php echo htmlspecialchars($departmentData['name']); ?></h1>

                <a href="modules.php?action=add&tab=modules" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Module
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="modulesTable">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Credits</th>
                                <th>Semester</th>
                                <th>Academic Year</th>
                                <th>Assignments</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($modules as $module): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($module['code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($module['name']); ?></td>
                                <td><?php echo $module['credits']; ?></td>
                                <td><?php echo htmlspecialchars($module['semester']); ?></td>
                                <td><?php echo htmlspecialchars($module['academic_year']); ?></td>
                                <td>
                                    <?php if ($module['assignment_count'] > 0): ?>
                                    <span class="badge bg-info"><?php echo $module['assignment_count']; ?> classes</span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($module['status'] === 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="modules.php?action=edit&id=<?php echo $module['id']; ?>&tab=modules"
                                       class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger"
                                            onclick="confirmDeleteModule(<?php echo $module['id']; ?>, '<?php echo htmlspecialchars($module['name']); ?>')"
                                            title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php elseif ($action === 'add' || ($action === 'edit' && $editModule)): ?>
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?>"></i>
                    <?php echo $action === 'add' ? 'Add New Module' : 'Edit Module'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $action; ?>">
                    <input type="hidden" name="tab" value="modules">
                    <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="module_id" value="<?php echo $editModule['id']; ?>">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="code" class="form-label">Module Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="code" name="code"
                                   value="<?php echo htmlspecialchars($editModule['code'] ?? ''); ?>"
                                   placeholder="e.g., CS101" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Module Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?php echo htmlspecialchars($editModule['name'] ?? ''); ?>"
                                   placeholder="e.g., Introduction to Programming" required>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label for="description" class="form-label">Description</label>
                            <!-- Custom Toolbar -->
                            <div class="editor-toolbar mb-2 p-2 bg-light border rounded" style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
                                <!-- Undo/Redo -->
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatText('undo')" title="Undo">
                                    <i class="fas fa-undo"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatText('redo')" title="Redo">
                                    <i class="fas fa-redo"></i>
                                </button>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Headers -->
                                <select class="form-select form-select-sm" onchange="formatText('formatBlock', this.value); this.value='';" style="width: auto;" title="Heading">
                                    <option value="">Header</option>
                                    <option value="h1">H1</option>
                                    <option value="h2">H2</option>
                                    <option value="h3">H3</option>
                                    <option value="h4">H4</option>
                                    <option value="h5">H5</option>
                                    <option value="h6">H6</option>
                                    <option value="p">Normal</option>
                                </select>
                                
                                <!-- Font Size -->
                                <select class="form-select form-select-sm" onchange="changeFontSize(parseInt(this.value)); this.value='';" style="width: auto;" title="Font Size">
                                    <option value="">Size</option>
                                    <option value="8">8px</option>
                                    <option value="10">10px</option>
                                    <option value="12">12px</option>
                                    <option value="14">14px</option>
                                    <option value="16">16px</option>
                                    <option value="18">18px</option>
                                    <option value="20">20px</option>
                                    <option value="24">24px</option>
                                    <option value="28">28px</option>
                                    <option value="32">32px</option>
                                    <option value="36">36px</option>
                                    <option value="48">48px</option>
                                </select>
                                
                                <!-- Font Family -->
                                <select class="form-select form-select-sm" onchange="changeFontFamily(this.value); this.value='';" style="width: auto;" title="Font">
                                    <option value="">Font</option>
                                    <option value="Arial">Arial</option>
                                    <option value="Times New Roman">Times</option>
                                    <option value="Courier New">Courier</option>
                                    <option value="Georgia">Georgia</option>
                                    <option value="Verdana">Verdana</option>
                                    <option value="Comic Sans MS">Comic Sans</option>
                                </select>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Text Formatting -->
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('bold')" title="Bold">
                                    <i class="fas fa-bold"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('italic')" title="Italic">
                                    <i class="fas fa-italic"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('underline')" title="Underline">
                                    <i class="fas fa-underline"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('strikeThrough')" title="Strikethrough">
                                    <i class="fas fa-strikethrough"></i>
                                </button>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Superscript/Subscript -->
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('superscript')" title="Superscript">
                                    X<sup>2</sup>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('subscript')" title="Subscript">
                                    X<sub>2</sub>
                                </button>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Text Color -->
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Text Color">
                                        <i class="fas fa-palette"></i>
                                    </button>
                                    <ul class="dropdown-menu p-2" style="min-width: 200px;">
                                        <li class="d-flex flex-wrap gap-1">
                                            <button type="button" class="btn btn-sm" style="background-color: #000000; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#000000')" title="Black"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #FF0000; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FF0000')" title="Red"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #00FF00; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#00FF00')" title="Green"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #0000FF; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#0000FF')" title="Blue"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #FFFF00; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFFF00')" title="Yellow"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #FF00FF; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FF00FF')" title="Magenta"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #00FFFF; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#00FFFF')" title="Cyan"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #FFA500; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFA500')" title="Orange"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #800080; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#800080')" title="Purple"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #FFC0CB; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFC0CB')" title="Pink"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #A52A2A; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#A52A2A')" title="Brown"></button>
                                            <button type="button" class="btn btn-sm" style="background-color: #808080; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#808080')" title="Gray"></button>
                                        </li>
                                    </ul>
                                </div>
                                
                                <!-- Background Color -->
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Background Color">
                                        <i class="fas fa-fill-drip"></i>
                                    </button>
                                    <ul class="dropdown-menu p-2" style="min-width: 200px;">
                                        <li class="d-flex flex-wrap gap-1">
                                            <button type="button" class="btn btn-sm border" style="background-color: #FFFFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFFFF')" title="White"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #FFFF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFF00')" title="Yellow"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #00FF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FF00')" title="Green"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #00FFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FFFF')" title="Cyan"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #FF00FF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FF00FF')" title="Magenta"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #FFA500; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFA500')" title="Orange"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #FFC0CB; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFC0CB')" title="Pink"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #E6E6FA; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#E6E6FA')" title="Lavender"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #F0E68C; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#F0E68C')" title="Khaki"></button>
                                            <button type="button" class="btn btn-sm border" style="background-color: #D3D3D3; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#D3D3D3')" title="Light Gray"></button>
                                        </li>
                                    </ul>
                                </div>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Alignment -->
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyLeft')" title="Align Left">
                                    <i class="fas fa-align-left"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyCenter')" title="Align Center">
                                    <i class="fas fa-align-center"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyRight')" title="Align Right">
                                    <i class="fas fa-align-right"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyFull')" title="Justify">
                                    <i class="fas fa-align-justify"></i>
                                </button>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Lists -->
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(false)" title="Bullet List">
                                    <i class="fas fa-list-ul"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(true)" title="Numbered List">
                                    <i class="fas fa-list-ol"></i>
                                </button>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Indent -->
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('indent')" title="Increase Indent">
                                    <i class="fas fa-indent"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('outdent')" title="Decrease Indent">
                                    <i class="fas fa-outdent"></i>
                                </button>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Insert -->
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertLink()" title="Insert Link">
                                    <i class="fas fa-link"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertImage()" title="Insert Image">
                                    <i class="fas fa-image"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="insertHR()" title="Horizontal Rule">
                                    <i class="fas fa-minus"></i>
                                </button>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Spacing -->
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Spacing">
                                        <i class="fas fa-text-height"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" onclick="insertSpacing('linebreak'); return false;">Line Break</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="insertSpacing('paragraph'); return false;">Paragraph</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="insertSpacing('nbsp'); return false;">Non-breaking Space</a></li>
                                    </ul>
                                </div>
                                
                                <!-- Border -->
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="toggleBorder()" title="Toggle Border">
                                    <i class="fas fa-border-style"></i>
                                </button>
                                
                                <div class="border-start ps-2 ms-1"></div>
                                
                                <!-- Case -->
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Change Case">
                                        <i class="fas fa-font"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" onclick="changeCase('uppercase'); return false;">UPPERCASE</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="changeCase('lowercase'); return false;">lowercase</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="changeCase('capitalize'); return false;">Capitalize</a></li>
                                    </ul>
                                </div>
                                
                                <!-- Clear Formatting -->
                                <button type="button" class="btn btn-sm btn-outline-warning" onclick="clearFormatting()" title="Clear Formatting">
                                    <i class="fas fa-eraser"></i>
                                </button>
                            </div>
                            
                            <!-- Contenteditable div for rich text editing -->
                            <div class="form-control" id="descriptionEditor" contenteditable="true" style="min-height: 300px; padding: 10px; overflow: auto;"><?php echo isset($editModule['description']) ? $editModule['description'] : ''; ?></div>
                            <!-- Hidden textarea to store content for form submission -->
                            <textarea id="description" name="description" style="display: none;"><?php echo htmlspecialchars($editModule['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="credits" class="form-label">Credits <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="credits" name="credits"
                                   value="<?php echo $editModule['credits'] ?? 3; ?>" min="1" max="10" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                            <select class="form-control" id="semester" name="semester" required>
                                <option value="Semester 1" <?php echo ($editModule['semester'] ?? '') === 'Semester 1' ? 'selected' : ''; ?>>Semester 1</option>
                                <option value="Semester 2" <?php echo ($editModule['semester'] ?? '') === 'Semester 2' ? 'selected' : ''; ?>>Semester 2</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="academic_year" class="form-label">Academic Year <span class="text-danger">*</span></label>
                            <select class="form-control" id="academic_year" name="academic_year" required>
                                <?php foreach ($academicYears as $year): ?>
                                <option value="<?php echo $year; ?>" <?php echo ($editModule['academic_year'] ?? '') === $year ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-control" id="status" name="status" required>
                                <option value="active" <?php echo ($editModule['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($editModule['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="modules.php?tab=modules" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary" onclick="syncEditorContent(); return true;">
                            <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Module' : 'Update Module'; ?>
                        </button>
                    </div>
                </form>
                
                <script>
                // Rich text editor functions
                function formatText(command, value = null) {
                    document.execCommand(command, false, value);
                    document.getElementById('descriptionEditor').focus();
                }

                function insertList(ordered) {
                    const command = ordered ? 'insertOrderedList' : 'insertUnorderedList';
                    document.execCommand(command, false, null);
                    document.getElementById('descriptionEditor').focus();
                }

                function changeFontSize(size) {
                    const selection = window.getSelection();
                    if (selection.rangeCount > 0) {
                        const range = selection.getRangeAt(0);
                        const span = document.createElement('span');
                        span.style.fontSize = size + 'px';
                        try {
                            range.surroundContents(span);
                        } catch(e) {
                            span.textContent = range.toString();
                            range.deleteContents();
                            range.insertNode(span);
                        }
                    }
                    document.getElementById('descriptionEditor').focus();
                }

                function changeFontFamily(font) {
                    document.execCommand('fontName', false, font);
                    document.getElementById('descriptionEditor').focus();
                }

                function insertLink() {
                    const url = prompt('Enter URL:');
                    if (url) {
                        document.execCommand('createLink', false, url);
                        document.getElementById('descriptionEditor').focus();
                    }
                }

                function insertImage() {
                    const url = prompt('Enter image URL:');
                    if (url) {
                        document.execCommand('insertImage', false, url);
                        document.getElementById('descriptionEditor').focus();
                    }
                }

                function insertHR() {
                    document.execCommand('insertHorizontalRule', false, null);
                    document.getElementById('descriptionEditor').focus();
                }

                function changeCase(command) {
                    const selection = window.getSelection();
                    if (selection.rangeCount > 0) {
                        const range = selection.getRangeAt(0);
                        const text = range.toString();
                        let newText = '';
                        
                        switch(command) {
                            case 'uppercase':
                                newText = text.toUpperCase();
                                break;
                            case 'lowercase':
                                newText = text.toLowerCase();
                                break;
                            case 'capitalize':
                                newText = text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
                                break;
                        }
                        
                        range.deleteContents();
                        range.insertNode(document.createTextNode(newText));
                    }
                    document.getElementById('descriptionEditor').focus();
                }

                function clearFormatting() {
                    document.execCommand('removeFormat', false, null);
                    document.getElementById('descriptionEditor').focus();
                }

                function toggleBorder() {
                    const selection = window.getSelection();
                    if (selection.rangeCount > 0) {
                        const range = selection.getRangeAt(0);
                        const selectedElement = range.commonAncestorContainer.nodeType === Node.ELEMENT_NODE ? 
                            range.commonAncestorContainer : range.commonAncestorContainer.parentElement;
                        
                        if (selectedElement.style.border) {
                            selectedElement.style.border = '';
                        } else {
                            selectedElement.style.border = '1px solid #ccc';
                            selectedElement.style.padding = '5px';
                        }
                    }
                    document.getElementById('descriptionEditor').focus();
                }

                function insertSpacing(type) {
                    switch(type) {
                        case 'linebreak':
                            document.execCommand('insertLineBreak', false, null);
                            break;
                        case 'paragraph':
                            document.execCommand('insertParagraph', false, null);
                            break;
                        case 'nbsp':
                            document.execCommand('insertHTML', false, '&nbsp;');
                            break;
                    }
                    document.getElementById('descriptionEditor').focus();
                }

                // Sync contenteditable div content to hidden textarea before form submission
                function syncEditorContent() {
                    const editor = document.getElementById('descriptionEditor');
                    const textarea = document.getElementById('description');
                    if (editor && textarea) {
                        textarea.value = editor.innerHTML;
                    }
                }

                // Initialize editor
                document.addEventListener('DOMContentLoaded', function() {
                    const editor = document.getElementById('descriptionEditor');
                    if (editor) {
                        editor.style.minHeight = '300px';
                        editor.style.border = '1px solid #ced4da';
                        editor.style.padding = '10px';
                        editor.style.borderRadius = '4px';
                        editor.style.backgroundColor = '#fff';
                        editor.style.overflow = 'auto';
                        
                        // Sync content on input
                        editor.addEventListener('input', function() {
                            syncEditorContent();
                        });
                    }
                    
                    // Sync before form submission
                    const form = document.querySelector('form[method="POST"]');
                    if (form) {
                        form.addEventListener('submit', function(e) {
                            syncEditorContent();
                        });
                    }
                });
                </script>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Assignments Tab -->
    <div class="tab-pane fade <?php echo $tab === 'assignments' ? 'show active' : ''; ?>" id="assignments-tab">
        <div class="row">
            <!-- Assign Button -->
            <!-- Moved to card header -->

            <!-- Assignments List -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list"></i> Current Assignments
                        </h5>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#assignModuleModal">
                            <i class="fas fa-plus"></i> Assign Module to Class
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($assignments)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No module assignments yet. Use the form to assign modules to classes.
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="assignmentsTable">
                                <thead>
                                    <tr>
                                        <th>Module</th>
                                        <th>Class</th>
                                        <th>Lecturer</th>
                                        <th>Schedule</th>
                                        <th>Room</th>
                                        <th>Semester</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assignments as $assignment): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($assignment['module_code']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($assignment['module_name']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($assignment['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['teacher_name']); ?></td>
                                        <td>
                                            <strong><?php echo ucwords(str_replace(',', ', ', $assignment['days'])); ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo date('H:i', strtotime($assignment['start_time'])); ?> -
                                                <?php echo date('H:i', strtotime($assignment['end_time'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($assignment['room_id']): ?>
                                                <?php echo htmlspecialchars($assignment['room_name'] . ' - ' . $assignment['room_number']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Not assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            Sem <?php echo htmlspecialchars($assignment['semester']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($assignment['academic_year']); ?></small>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                            <?php 
                                                $roomDisplay = (!empty($assignment['room_id']) && !empty($assignment['room_name'])) 
                                                    ? htmlspecialchars($assignment['room_name'] . ' - ' . $assignment['room_number']) 
                                                    : 'Not assigned';
                                            ?>
                                            <button type="button" class="btn btn-sm btn-info view-assignment-btn" 
                                                    title="View Details"
                                                    data-id="<?php echo $assignment['primary_id']; ?>"
                                                    data-module-code="<?php echo htmlspecialchars($assignment['module_code']); ?>"
                                                    data-module-name="<?php echo htmlspecialchars($assignment['module_name']); ?>"
                                                    data-class-name="<?php echo htmlspecialchars($assignment['class_name']); ?>"
                                                    data-teacher-name="<?php echo htmlspecialchars($assignment['teacher_name']); ?>"
                                                    data-days="<?php echo htmlspecialchars($assignment['days']); ?>"
                                                    data-start-time="<?php echo $assignment['start_time']; ?>"
                                                    data-end-time="<?php echo $assignment['end_time']; ?>"
                                                    data-room-name="<?php echo htmlspecialchars($roomDisplay); ?>"
                                                    data-semester="<?php echo $assignment['semester']; ?>"
                                                    data-academic-year="<?php echo htmlspecialchars($assignment['academic_year']); ?>"
                                                    onclick="loadAssignmentDetails(this.dataset.id, this.dataset.moduleCode, this.dataset.moduleName, this.dataset.className, this.dataset.teacherName, this.dataset.days, this.dataset.startTime, this.dataset.endTime, this.dataset.roomName, this.dataset.semester, this.dataset.academicYear)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-warning edit-assignment-btn" 
                                                    title="Edit Assignment"
                                                    data-assignment-id="<?php echo $assignment['primary_id']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger delete-assignment-btn" 
                                                    title="Delete"
                                                    data-assignment-id="<?php echo $assignment['primary_id']; ?>"
                                                    data-module-code="<?php echo htmlspecialchars($assignment['module_code']); ?>"
                                                    data-class-name="<?php echo htmlspecialchars($assignment['class_name']); ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            </div>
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
        </div>
    </div>
</div>

<!-- View Assignment Modal -->
<div class="modal fade" id="viewAssignmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Assignment Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Module</h6>
                        <p class="mb-0"><strong id="view-module-code"></strong> <br> <span id="view-module-name"></span></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Class</h6>
                        <p class="mb-0"><strong id="view-class-name"></strong></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Lecturer</h6>
                        <p class="mb-0"><strong id="view-lecturer-name"></strong></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Schedule</h6>
                        <p class="mb-0"><strong id="view-day-name"></strong><br><small id="view-time-slot"></small></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Room</h6>
                        <p class="mb-0"><strong id="view-room-name"></strong></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Academic Period</h6>
                        <p class="mb-0"><strong id="view-semester"></strong> / <span id="view-academic-year"></span></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Assignment Modal -->
<div class="modal fade" id="editAssignmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title">
                    <i class="fas fa-edit"></i> Edit Module Assignment
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                <form id="editAssignmentForm" method="POST" action="modules.php?action=edit_assignment">
                    <input type="hidden" id="edit_assignment_id" name="assignment_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Module <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_module" readonly>
                        <input type="hidden" id="edit_module_id" name="module_id">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Class <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_class" readonly>
                        <input type="hidden" id="edit_class_id" name="class_id">
                        <small id="edit_class_modules" class="form-text text-muted"></small>
                    </div>

                    <div class="mb-3">
                        <label for="edit_teacher_id" class="form-label">Lecturer <span class="text-danger">*</span></label>
                        <select class="form-control" id="edit_teacher_id" name="teacher_id" required>
                            <option value="">-- Select Lecturer --</option>
                            <?php foreach ($lecturers as $lecturer): ?>
                            <option value="<?php echo $lecturer['id']; ?>">
                                <?php echo htmlspecialchars($lecturer['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="edit_lecturer_modules" class="form-text text-muted"></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Days of Week <span class="text-danger">*</span></label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input edit_days_checkbox" type="checkbox" name="days_of_week[]" value="monday" id="edit_day_monday">
                                    <label class="form-check-label" for="edit_day_monday">Monday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input edit_days_checkbox" type="checkbox" name="days_of_week[]" value="tuesday" id="edit_day_tuesday">
                                    <label class="form-check-label" for="edit_day_tuesday">Tuesday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input edit_days_checkbox" type="checkbox" name="days_of_week[]" value="wednesday" id="edit_day_wednesday">
                                    <label class="form-check-label" for="edit_day_wednesday">Wednesday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input edit_days_checkbox" type="checkbox" name="days_of_week[]" value="thursday" id="edit_day_thursday">
                                    <label class="form-check-label" for="edit_day_thursday">Thursday</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input edit_days_checkbox" type="checkbox" name="days_of_week[]" value="friday" id="edit_day_friday">
                                    <label class="form-check-label" for="edit_day_friday">Friday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input edit_days_checkbox" type="checkbox" name="days_of_week[]" value="saturday" id="edit_day_saturday">
                                    <label class="form-check-label" for="edit_day_saturday">Saturday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input edit_days_checkbox" type="checkbox" name="days_of_week[]" value="sunday" id="edit_day_sunday">
                                    <label class="form-check-label" for="edit_day_sunday">Sunday</label>
                                </div>
                            </div>
                        </div>
                        <small class="form-text text-danger d-none" id="edit_days_error">Please select at least one day</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_start_date" name="start_date" required>
                            <small class="form-text text-muted">When should the assignment begin?</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_end_date" class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_end_date" name="end_date" required>
                            <small class="form-text text-muted">When should the assignment end?</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Time Slot <span class="text-danger">*</span></label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="time_mode" id="edit_time_mode_preset" value="preset" checked onchange="toggleEditTimeMode()">
                            <label class="form-check-label" for="edit_time_mode_preset">
                                Select from Preset Slots
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="time_mode" id="edit_time_mode_custom" value="custom" onchange="toggleEditTimeMode()">
                            <label class="form-check-label" for="edit_time_mode_custom">
                                Custom Time Entry
                            </label>
                        </div>
                    </div>

                    <div class="mb-3" id="edit_preset_slot_div">
                        <label for="edit_preset_slot" class="form-label">Preset Time Slot</label>
                        <select class="form-control" id="edit_preset_slot" name="preset_slot" onchange="fillEditTimeFromSlot()">
                            <option value="">-- Select Time Slot --</option>
                            <?php foreach ($timeSlots as $slot): ?>
                            <option value="<?php echo $slot['id']; ?>"
                                    data-start="<?php echo $slot['start_time']; ?>"
                                    data-end="<?php echo $slot['end_time']; ?>"
                                    data-category="<?php echo $slot['program_type']; ?>">
                                <?php echo htmlspecialchars($slot['name'] . ' (' . date('H:i', strtotime($slot['start_time'])) . ' - ' . date('H:i', strtotime($slot['end_time'])) . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row" id="edit_custom_time_div" style="display: none;">
                        <div class="col-6 mb-3">
                            <label for="edit_start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="edit_start_time" name="start_time" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="edit_end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="edit_end_time" name="end_time" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_room_id" class="form-label">Room</label>
                        <select class="form-control" id="edit_room_id" name="room_id">
                            <option value="">-- Select Room (Optional) --</option>
                            <?php foreach ($rooms as $room): ?>
                            <?php if ($room['status'] === 'active'): ?>
                            <option value="<?php echo $room['id']; ?>">
                                <?php echo htmlspecialchars($room['name'] . ' - ' . $room['number'] . ' (Capacity: ' . $room['capacity'] . ')'); ?>
                            </option>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Only available rooms are shown</small>
                    </div>
                    <div class="mb-3">
                        <label for="edit_category" class="form-label">Program Category <span class="text-danger">*</span></label>
                        <select class="form-control" id="edit_category" name="category" required>
                            <option value="day">Day Program</option>
                            <option value="evening">Evening Program</option>
                            <option value="weekend">Weekend Program</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit_semester" class="form-label">Semester <span class="text-danger">*</span></label>
                        <select class="form-control" id="edit_semester" name="semester" required>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit_academic_year" class="form-label">Academic Year <span class="text-danger">*</span></label>
                        <select class="form-control" id="edit_academic_year" name="academic_year" required>
                            <?php foreach ($academicYears as $year): ?>
                            <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="btn btn-warning" onclick="submitEditAssignment()">
                    <i class="fas fa-save"></i> Update Assignment
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Assign Module Modal -->
<div class="modal fade" id="assignModuleModal" tabindex="-1" size="lg">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-plus-circle"></i> Assign Module to Class
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                <form method="POST" action="modules.php?action=assign" id="assignmentForm">
                    <div class="mb-3">
                        <label for="module_id" class="form-label">Module <span class="text-danger">*</span></label>
                        <select class="form-control" id="module_id" name="module_id" required>
                            <option value="">-- Select Module --</option>
                            <?php foreach ($modules as $module): ?>
                            <?php if ($module['status'] === 'active'): ?>
                            <option value="<?php echo $module['id']; ?>">
                                <?php echo htmlspecialchars($module['code'] . ' - ' . $module['name']); ?>
                            </option>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="class_id" class="form-label">Class <span class="text-danger">*</span></label>
                        <select class="form-control" id="class_id" name="class_id" required onchange="showClassModules(this.value)">
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo htmlspecialchars($class['name'] . ' (' . $class['code'] . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="classModules" class="form-text text-muted"></small>
                    </div>
                    <div class="mb-3">
                        <label for="teacher_id" class="form-label">Lecturer <span class="text-danger">*</span></label>
                        <select class="form-control" id="teacher_id" name="teacher_id" required onchange="showLecturerModules(this.value)">
                            <option value="">-- Select Lecturer --</option>
                            <?php foreach ($lecturers as $lecturer): ?>
                            <option value="<?php echo $lecturer['id']; ?>" data-modules="<?php echo htmlspecialchars($lecturer['current_modules'] ?? ''); ?>">
                                <?php echo htmlspecialchars($lecturer['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="lecturerModules" class="form-text text-muted"></small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Days of Week <span class="text-danger">*</span></label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input days-checkbox" type="checkbox" name="days_of_week[]" value="monday" id="day_monday">
                                    <label class="form-check-label" for="day_monday">Monday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input days-checkbox" type="checkbox" name="days_of_week[]" value="tuesday" id="day_tuesday">
                                    <label class="form-check-label" for="day_tuesday">Tuesday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input days-checkbox" type="checkbox" name="days_of_week[]" value="wednesday" id="day_wednesday">
                                    <label class="form-check-label" for="day_wednesday">Wednesday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input days-checkbox" type="checkbox" name="days_of_week[]" value="thursday" id="day_thursday">
                                    <label class="form-check-label" for="day_thursday">Thursday</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input days-checkbox" type="checkbox" name="days_of_week[]" value="friday" id="day_friday">
                                    <label class="form-check-label" for="day_friday">Friday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input days-checkbox" type="checkbox" name="days_of_week[]" value="saturday" id="day_saturday">
                                    <label class="form-check-label" for="day_saturday">Saturday</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input days-checkbox" type="checkbox" name="days_of_week[]" value="sunday" id="day_sunday">
                                    <label class="form-check-label" for="day_sunday">Sunday</label>
                                </div>
                            </div>
                        </div>
                        <small class="form-text text-danger d-none" id="days-error">Please select at least one day</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required>
                            <small class="form-text text-muted">When should the assignments begin?</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo date('Y-m-d', strtotime('+3 months')); ?>" required>
                            <small class="form-text text-muted">When should the assignments end?</small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Time Slot <span class="text-danger">*</span></label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="time_mode" id="time_mode_preset" value="preset" checked onchange="toggleTimeMode()">
                            <label class="form-check-label" for="time_mode_preset">
                                Select from Preset Slots
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="time_mode" id="time_mode_custom" value="custom" onchange="toggleTimeMode()">
                            <label class="form-check-label" for="time_mode_custom">
                                Custom Time Entry
                            </label>
                        </div>
                    </div>
                    <div class="mb-3" id="preset_slot_div">
                        <label for="preset_slot" class="form-label">Preset Time Slot</label>
                        <select class="form-control" id="preset_slot" name="preset_slot" onchange="fillTimeFromSlot()">
                            <option value="">-- Select Time Slot --</option>
                            <?php foreach ($timeSlots as $slot): ?>
                            <option value="<?php echo $slot['id']; ?>"
                                    data-start="<?php echo $slot['start_time']; ?>"
                                    data-end="<?php echo $slot['end_time']; ?>"
                                    data-category="<?php echo $slot['program_type']; ?>">
                                <?php echo htmlspecialchars($slot['name'] . ' (' . date('H:i', strtotime($slot['start_time'])) . ' - ' . date('H:i', strtotime($slot['end_time'])) . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row" id="custom_time_div" style="display: none;">
                        <div class="col-6 mb-3">
                            <label for="start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="start_time" name="start_time">
                        </div>
                        <div class="col-6 mb-3">
                            <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="end_time" name="end_time">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="room_id" class="form-label">Room</label>
                        <select class="form-control" id="room_id" name="room_id">
                            <option value="">-- Select Room (Optional) --</option>
                            <?php foreach ($rooms as $room): ?>
                            <?php if ($room['status'] === 'active'): ?>
                            <option value="<?php echo $room['id']; ?>">
                                <?php echo htmlspecialchars($room['name'] . ' - ' . $room['number'] . ' (Capacity: ' . $room['capacity'] . ')'); ?>
                            </option>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Select a room if available</small>
                    </div>
                    <div class="mb-3">
                        <label for="category" class="form-label">Program Category <span class="text-danger">*</span></label>
                        <select class="form-control" id="category" name="category" required>
                            <option value="day">Day Program</option>
                            <option value="evening">Evening Program</option>
                            <option value="weekend">Weekend Program</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                        <select class="form-control" id="semester" name="semester" required>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="academic_year" class="form-label">Academic Year <span class="text-danger">*</span></label>
                        <select class="form-control" id="academic_year" name="academic_year" required>
                            <?php foreach ($academicYears as $year): ?>
                            <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="btn btn-success" onclick="submitAssignmentForm()">
                    <i class="fas fa-link"></i> Assign Module & Update Timetable
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Forms -->
<form id="deleteModuleForm" method="POST" style="display: none;">
    <input type="hidden" name="module_id" id="deleteModuleId">
</form>

<form id="deleteAssignmentForm" method="POST" style="display: none;">
    <input type="hidden" name="assignment_id" id="deleteAssignmentId">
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
// Function to show current modules assigned to class
function showClassModules(classId) {
    const modulesDiv = document.getElementById('classModules');
    if (!classId) {
        modulesDiv.innerHTML = '';
        return;
    }
    
    console.log('Fetching class modules for class ID:', classId);
    modulesDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    
    fetch('../../api/get-class-modules.php?class_id=' + classId)
        .then(response => {
            console.log('Class modules response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Class modules data:', data);
            if (data.success && data.modules.length > 0) {
                let html = '<i class="fas fa-book"></i> Currently assigned modules: ';
                html += data.modules.map(m => `${m.code} - ${m.name}`).join(', ');
                modulesDiv.innerHTML = html;
                modulesDiv.style.color = '#0d6efd';
            } else {
                modulesDiv.innerHTML = '<i class="fas fa-info-circle"></i> No modules currently assigned to this class';
                modulesDiv.style.color = '#6c757d';
            }
        })
        .catch(error => {
            console.error('Error loading class modules:', error);
            modulesDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error loading modules';
            modulesDiv.style.color = '#dc3545';
        });
}

// Function to show current modules assigned to lecturer (max 3)
function showLecturerModules(lecturerId) {
    const modulesDiv = document.getElementById('lecturerModules');
    if (!lecturerId) {
        modulesDiv.innerHTML = '';
        return;
    }
    
    console.log('Fetching lecturer modules for lecturer ID:', lecturerId);
    modulesDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    
    fetch('../../api/get-lecturer-modules.php?lecturer_id=' + lecturerId)
        .then(response => {
            console.log('Lecturer modules response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Lecturer modules data:', data);
            if (data.success) {
                if (data.modules.length > 0) {
                    let html = '<i class="fas fa-book"></i> Currently teaching (' + data.modules.length + '/3): ';
                    html += data.modules.map(m => `${m.code} - ${m.name}`).join(', ');
                    modulesDiv.innerHTML = html;
                    modulesDiv.style.color = data.modules.length >= 3 ? '#dc3545' : '#0d6efd';
                } else {
                    modulesDiv.innerHTML = '<i class="fas fa-info-circle"></i> No current module assignments (0/3)';
                    modulesDiv.style.color = '#6c757d';
                }
            } else {
                modulesDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error: ' + (data.message || 'Unknown error');
                modulesDiv.style.color = '#dc3545';
            }
        })
        .catch(error => {
            console.error('Error loading lecturer modules:', error);
            modulesDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error loading modules';
            modulesDiv.style.color = '#dc3545';
        });
}

// Function to load available rooms based on time slot and date
function loadAvailableRooms() {
    const startTime = document.getElementById('start_time').value;
    const endTime = document.getElementById('end_time').value;
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    const roomSelect = document.getElementById('room_id');
    
    // Get selected days
    const selectedDays = [];
    document.querySelectorAll('.days-checkbox:checked').forEach(checkbox => {
        selectedDays.push(checkbox.value);
    });
    
    console.log('Loading rooms for:', {startTime, endTime, startDate, endDate, selectedDays});
    
    if (!startTime || !endTime || !startDate || !endDate || selectedDays.length === 0) {
        console.log('Missing parameters, skipping room load');
        // Restore original room options if they exist
        if (roomSelect.options.length === 1 && roomSelect.options[0].textContent.includes('Loading')) {
            roomSelect.innerHTML = '<option value="">-- Select Room --</option>';
        }
        return;
    }
    
    // Show loading state
    const currentOptions = roomSelect.innerHTML;
    roomSelect.innerHTML = '<option value="">-- Loading rooms... --</option>';
    
    const params = new URLSearchParams({
        start_time: startTime.substring(0, 5), // Take only HH:MM
        end_time: endTime.substring(0, 5), // Take only HH:MM
        start_date: startDate,
        end_date: endDate,
        days: selectedDays.join(',')
    });
    
    console.log('Fetching rooms with params:', params.toString());
    
    fetch('../../api/get_available_rooms.php?' + params.toString())
        .then(response => {
            console.log('Rooms response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Rooms data:', data);
            if (data.success) {
                // Clear current options except the default
                roomSelect.innerHTML = '<option value="">-- Select Room --</option>';
                
                if (data.rooms.length > 0) {
                    data.rooms.forEach(room => {
                        const option = document.createElement('option');
                        option.value = room.id;
                        option.textContent = `${room.name} - ${room.number} (Capacity: ${room.capacity})`;
                        if (room.status === 'partial') {
                            option.textContent += ' - Partially Available';
                            option.style.color = '#ffc107';
                        }
                        roomSelect.appendChild(option);
                    });
                } else {
                    const option = document.createElement('option');
                    option.value = '';
                    option.textContent = 'No rooms available for this time slot';
                    option.disabled = true;
                    roomSelect.appendChild(option);
                }
            } else {
                roomSelect.innerHTML = '<option value="">-- Select Room --</option>';
                console.error('Room API error:', data.message);
            }
        })
        .catch(error => {
            console.error('Error loading available rooms:', error);
            roomSelect.innerHTML = currentOptions; // Restore original options
        });
}

// Function to load available rooms for edit modal
function loadEditAvailableRooms() {
    const startTime = document.getElementById('edit_start_time').value;
    const endTime = document.getElementById('edit_end_time').value;
    const startDate = document.getElementById('edit_start_date').value;
    const endDate = document.getElementById('edit_end_date').value;
    const roomSelect = document.getElementById('edit_room_id');
    
    // Get selected days
    const selectedDays = [];
    document.querySelectorAll('.edit_days_checkbox:checked').forEach(checkbox => {
        selectedDays.push(checkbox.value);
    });
    
    console.log('Loading edit rooms for:', {startTime, endTime, startDate, endDate, selectedDays});
    
    if (!startTime || !endTime || !startDate || !endDate || selectedDays.length === 0) {
        console.log('Missing parameters, skipping edit room load');
        // Restore original room options if they exist
        if (roomSelect.options.length === 1 && roomSelect.options[0].textContent.includes('Loading')) {
            roomSelect.innerHTML = '<option value="">-- Select Room --</option>';
        }
        return;
    }
    
    // Show loading state
    const currentOptions = roomSelect.innerHTML;
    roomSelect.innerHTML = '<option value="">-- Loading rooms... --</option>';
    
    const params = new URLSearchParams({
        start_time: startTime.substring(0, 5), // Take only HH:MM
        end_time: endTime.substring(0, 5), // Take only HH:MM
        start_date: startDate,
        end_date: endDate,
        days: selectedDays.join(',')
    });
    
    console.log('Fetching edit rooms with params:', params.toString());
    
    fetch('../../api/get_available_rooms.php?' + params.toString())
        .then(response => {
            console.log('Edit rooms response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Edit rooms data:', data);
            if (data.success) {
                // Clear current options except the default
                roomSelect.innerHTML = '<option value="">-- Select Room --</option>';
                
                if (data.rooms.length > 0) {
                    data.rooms.forEach(room => {
                        const option = document.createElement('option');
                        option.value = room.id;
                        option.textContent = `${room.name} - ${room.number} (Capacity: ${room.capacity})`;
                        if (room.status === 'partial') {
                            option.textContent += ' - Partially Available';
                            option.style.color = '#ffc107';
                        }
                        roomSelect.appendChild(option);
                    });
                } else {
                    const option = document.createElement('option');
                    option.value = '';
                    option.textContent = 'No rooms available for this time slot';
                    option.disabled = true;
                    roomSelect.appendChild(option);
                }
            } else {
                roomSelect.innerHTML = '<option value="">-- Select Room --</option>';
                console.error('Edit room API error:', data.message);
            }
        })
        .catch(error => {
            console.error('Error loading edit available rooms:', error);
            roomSelect.innerHTML = currentOptions; // Restore original options
        });
}

// Function to fill time inputs from preset slot
function fillTimeFromSlot() {
    const presetSlot = document.getElementById('preset_slot');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const categoryInput = document.getElementById('category');
    
    if (presetSlot && presetSlot.value) {
        const selectedOption = presetSlot.options[presetSlot.selectedIndex];
        let startTime = selectedOption.getAttribute('data-start');
        let endTime = selectedOption.getAttribute('data-end');
        const category = selectedOption.getAttribute('data-category');
        
        // Ensure time format is HH:MM (remove seconds if present)
        if (startTime && startTime.length > 5) {
            startTime = startTime.substring(0, 5);
        }
        if (endTime && endTime.length > 5) {
            endTime = endTime.substring(0, 5);
        }
        
        console.log('Setting times:', {startTime, endTime});
        
        if (startTimeInput) {
            startTimeInput.value = startTime;
            startTimeInput.setAttribute('data-filled', 'true');
        }
        if (endTimeInput) {
            endTimeInput.value = endTime;
            endTimeInput.setAttribute('data-filled', 'true');
        }
        if (categoryInput && category) categoryInput.value = category;
        
        // Trigger room availability update
        setTimeout(loadAvailableRooms, 100);
    } else {
        // Clear time fields if no preset selected
        if (startTimeInput) {
            startTimeInput.value = '';
            startTimeInput.removeAttribute('data-filled');
        }
        if (endTimeInput) {
            endTimeInput.value = '';
            endTimeInput.removeAttribute('data-filled');
        }
    }
}

// Function to toggle between preset and custom time modes
function toggleTimeMode() {
    const presetMode = document.getElementById('time_mode_preset');
    const customMode = document.getElementById('time_mode_custom');
    const presetDiv = document.getElementById('preset_slot_div');
    const customDiv = document.getElementById('custom_time_div');
    
    if (presetMode && presetMode.checked) {
        if (presetDiv) presetDiv.style.display = 'block';
        if (customDiv) customDiv.style.display = 'none';
        // Fill time from selected preset
        fillTimeFromSlot();
    } else if (customMode && customMode.checked) {
        if (presetDiv) presetDiv.style.display = 'none';
        if (customDiv) customDiv.style.display = 'block';
    }
}

$(document).ready(function() {
    $('#modulesTable').DataTable({
        order: [[0, 'asc']],
        pageLength: 25
    });

    // Note: assignmentsTable is initialized in DOMContentLoaded to avoid conflicts
});

// Function to validate and submit assignment form
function validateAssignmentForm() {
    console.log('Validating assignment form...');
    
    const form = document.getElementById('assignmentForm');
    const timeMode = document.querySelector('input[name="time_mode"]:checked');
    const presetSlot = document.getElementById('preset_slot');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    
    console.log('Form validation data:', {
        timeMode: timeMode ? timeMode.value : 'none',
        presetSlot: presetSlot ? presetSlot.value : 'none',
        startTime: startTimeInput ? startTimeInput.value : 'none',
        endTime: endTimeInput ? endTimeInput.value : 'none'
    });
    
    // Validate basic required fields
    const moduleId = document.getElementById('module_id').value;
    const classId = document.getElementById('class_id').value;
    const teacherId = document.getElementById('teacher_id').value;
    
    if (!moduleId || !classId || !teacherId) {
        console.error('Missing required fields');
        alert('Please select module, class, and lecturer');
        return false;
    }
    
    // Validate time selection
    if (timeMode && timeMode.value === 'preset') {
        if (!presetSlot.value) {
            console.error('No preset slot selected');
            alert('Please select a preset time slot');
            return false;
        }
        
        // Ensure time fields are filled from preset
        fillTimeFromSlot();
        
        // Check if times were properly filled
        if (!startTimeInput.value || !endTimeInput.value) {
            console.error('Time fields not filled after preset selection');
            alert('Time slot selection failed. Please try again or use custom time entry.');
            return false;
        }
    } else if (timeMode && timeMode.value === 'custom') {
        // For custom mode, check if time fields are filled
        if (!startTimeInput.value || !endTimeInput.value) {
            console.error('Custom time fields not filled');
            alert('Please enter start and end times');
            return false;
        }
    }
    
    // Validate days selection
    const daysSelected = document.querySelectorAll('input[name="days_of_week[]"]:checked');
    if (daysSelected.length === 0) {
        console.error('No days selected');
        alert('Please select at least one day of the week');
        return false;
    }
    
    // Validate time logic
    if (startTimeInput.value && endTimeInput.value) {
        const start = new Date('2000-01-01 ' + startTimeInput.value);
        const end = new Date('2000-01-01 ' + endTimeInput.value);
        
        if (start >= end) {
            console.error('Invalid time range');
            alert('End time must be after start time');
            return false;
        }
    }
    
    console.log('Form validation passed');
    return true;
}

// Add form submit handler
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('assignmentForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            console.log('Form submit triggered');
            
            // Log all form data before submission
            const formData = new FormData(form);
            console.log('Form data being submitted:');
            for (let [key, value] of formData.entries()) {
                console.log(`${key}: ${value}`);
            }
            
            if (!validateAssignmentForm()) {
                console.log('Form validation failed');
                e.preventDefault();
                return false;
            }
            
            console.log('Form validation passed, submitting...');
            return true;
        });
        
        // Also add click handler for submit button
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.addEventListener('click', function(e) {
                console.log('Submit button clicked');
                // Let the form submit normally, validation will handle it
            });
        }
    }
});

function submitAssignmentForm() {
    console.log('submitAssignmentForm() called');
    
    const form = document.getElementById('assignmentForm');
    if (!form) {
        console.error('Assignment form not found');
        alert('Form not found');
        return;
    }
    
    // Log all form data before submission
    const formData = new FormData(form);
    console.log('Form data being submitted:');
    for (let [key, value] of formData.entries()) {
        console.log(`${key}: ${value}`);
    }
    
    if (!validateAssignmentForm()) {
        console.log('Form validation failed');
        return false;
    }
    
    console.log('Form validation passed, submitting...');
    
    // Submit the form
    form.submit();
}

function confirmDeleteModule(moduleId, name) {
    if (confirm('Are you sure you want to delete module "' + name + '"? This action cannot be undone.')) {
        document.getElementById('deleteModuleId').value = moduleId;
        document.getElementById('deleteModuleForm').action = 'modules.php?action=delete&tab=modules';
        document.getElementById('deleteModuleForm').submit();
    }
}

function confirmDeleteAssignment(assignmentId, moduleCode, className) {
    if (confirm('Are you sure you want to remove the assignment of "' + moduleCode + '" from "' + className + '"?')) {
        document.getElementById('deleteAssignmentId').value = assignmentId;
        document.getElementById('deleteAssignmentForm').action = 'modules.php?action=delete_assignment&tab=assignments';
        document.getElementById('deleteAssignmentForm').submit();
    }
}

function toggleEditTimeMode() {
    const mode = document.querySelector('input[name="time_mode"]:checked').value;
    const presetDiv = document.getElementById('edit_preset_slot_div');
    const customDiv = document.getElementById('edit_custom_time_div');
    const startTime = document.getElementById('edit_start_time');
    const endTime = document.getElementById('edit_end_time');

    if (mode === 'preset') {
        presetDiv.style.display = 'block';
        customDiv.style.display = 'none';
        startTime.removeAttribute('required');
        endTime.removeAttribute('required');
    } else {
        presetDiv.style.display = 'none';
        customDiv.style.display = 'block';
        startTime.setAttribute('required', 'required');
        endTime.setAttribute('required', 'required');
    }
}

function fillEditTimeFromSlot() {
    const slotSelect = document.getElementById('edit_preset_slot');
    const selectedOption = slotSelect.options[slotSelect.selectedIndex];

    if (selectedOption && selectedOption.value) {
        let startTime = selectedOption.getAttribute('data-start');
        let endTime = selectedOption.getAttribute('data-end');
        const category = selectedOption.getAttribute('data-category');
        
        // Ensure time format is HH:MM (remove seconds if present)
        if (startTime && startTime.length > 5) {
            startTime = startTime.substring(0, 5);
        }
        if (endTime && endTime.length > 5) {
            endTime = endTime.substring(0, 5);
        }
        
        console.log('Setting edit times:', {startTime, endTime});
        
        document.getElementById('edit_start_time').value = startTime;
        document.getElementById('edit_end_time').value = endTime;
        document.getElementById('edit_category').value = category;
    }
}

function validateDaysSelection(e) {
    const daysCheckboxes = document.querySelectorAll('.days-checkbox');
    const daysError = document.getElementById('days-error');
    const checkedDays = Array.from(daysCheckboxes).some(checkbox => checkbox.checked);
    
    if (!checkedDays) {
        daysError.classList.remove('d-none');
        e.preventDefault();
        return false;
    }
    daysError.classList.add('d-none');
    return true;
}

function validateDateRange() {
    const startDate = new Date(document.getElementById('start_date').value);
    const endDate = new Date(document.getElementById('end_date').value);
    
    if (startDate > endDate) {
        alert('Start date must be before end date');
        return false;
    }
    return true;
}

function validateAssignmentForm(e) {
    if (!validateDaysSelection(e)) {
        return false;
    }
    if (!validateDateRange()) {
        e.preventDefault();
        return false;
    }
    return true;
}

// Function to show class modules in edit modal
function showEditClassModules(classId) {
    const modulesDiv = document.getElementById('edit_class_modules');
    if (!classId) {
        modulesDiv.innerHTML = '';
        return;
    }
    
    console.log('Fetching edit class modules for class ID:', classId);
    
    fetch('../../api/get-class-modules.php?class_id=' + classId)
        .then(response => {
            console.log('Edit class modules response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Edit class modules data:', data);
            if (data.success && data.modules.length > 0) {
                let html = '<i class="fas fa-book"></i> Currently assigned modules: ';
                html += data.modules.map(m => `${m.code} - ${m.name}`).join(', ');
                modulesDiv.innerHTML = html;
                modulesDiv.style.color = '#0d6efd';
            } else {
                modulesDiv.innerHTML = '<i class="fas fa-info-circle"></i> No modules currently assigned to this class';
                modulesDiv.style.color = '#6c757d';
            }
        })
        .catch(error => {
            console.error('Error loading edit class modules:', error);
            modulesDiv.innerHTML = '';
        });
}

function showEditLecturerModules(lecturerId) {
    const modulesDiv = document.getElementById('edit_lecturer_modules');
    if (!lecturerId) {
        modulesDiv.innerHTML = '';
        return;
    }
    
    console.log('Fetching edit lecturer modules for lecturer ID:', lecturerId);
    
    fetch('../../api/get-lecturer-modules.php?lecturer_id=' + lecturerId)
        .then(response => {
            console.log('Edit lecturer modules response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Edit lecturer modules data:', data);
            if (data.success) {
                if (data.modules.length > 0) {
                    let html = '<i class="fas fa-book"></i> Currently teaching (' + data.modules.length + '/3): ';
                    html += data.modules.map(m => `${m.code} - ${m.name}`).join(', ');
                    modulesDiv.innerHTML = html;
                    modulesDiv.style.color = data.modules.length >= 3 ? '#dc3545' : '#0d6efd';
                } else {
                    modulesDiv.innerHTML = '<i class="fas fa-info-circle"></i> No current module assignments (0/3)';
                    modulesDiv.style.color = '#6c757d';
                }
            }
        })
        .catch(error => {
            console.error('Error loading edit lecturer modules:', error);
            modulesDiv.innerHTML = '';
        });
}

// Modal functions for viewing and editing assignments
function loadAssignmentDetails(id, moduleCode, moduleName, className, teacherName, days, startTime, endTime, roomName, semester, year) {
    console.log('loadAssignmentDetails called with:', arguments);
    document.getElementById('view-module-code').textContent = moduleCode;
    document.getElementById('view-module-name').textContent = moduleName;
    document.getElementById('view-class-name').textContent = className;
    document.getElementById('view-lecturer-name').textContent = teacherName;
    document.getElementById('view-day-name').textContent = (days || '').replace(/,/g, ', ').replace(/\b\w/g, l => l.toUpperCase());
    document.getElementById('view-time-slot').textContent = startTime + ' - ' + endTime;
    document.getElementById('view-room-name').textContent = roomName || 'Not assigned';
    document.getElementById('view-semester').textContent = 'Semester ' + semester;
    document.getElementById('view-academic-year').textContent = year;
    
    if (viewAssignmentModal) {
        viewAssignmentModal.show();
    } else {
        console.error('viewAssignmentModal is null');
    }
}

function loadAssignmentForEdit(assignmentId) {
    console.log('loadAssignmentForEdit called with:', assignmentId);
    // Fetch assignment data via AJAX
    fetch('modules.php?action=get_assignment&id=' + assignmentId)
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status + ': ' + response.statusText);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                const assignment = data.data;
                document.getElementById('edit_assignment_id').value = assignment.id;
                document.getElementById('edit_module').value = assignment.module_code + ' - ' + assignment.module_name;
                document.getElementById('edit_module_id').value = assignment.module_id;
                document.getElementById('edit_class').value = assignment.class_name;
                document.getElementById('edit_class_id').value = assignment.class_id;
                document.getElementById('edit_teacher_id').value = assignment.teacher_id;
                document.getElementById('edit_room_id').value = assignment.room_id || '';
                document.getElementById('edit_start_time').value = assignment.start_time;
                document.getElementById('edit_end_time').value = assignment.end_time;
                document.getElementById('edit_category').value = assignment.category || 'day';
                document.getElementById('edit_semester').value = assignment.semester;
                document.getElementById('edit_academic_year').value = assignment.academic_year;
                document.getElementById('edit_start_date').value = assignment.start_date;
                document.getElementById('edit_end_date').value = assignment.end_date;
                
                // Check all days for this assignment
                if (assignment.days_of_week && Array.isArray(assignment.days_of_week)) {
                    assignment.days_of_week.forEach(day => {
                        const checkbox = document.getElementById('edit_day_' + day);
                        if (checkbox) {
                            checkbox.checked = true;
                        }
                    });
                } else if (assignment.day_of_week) {
                    // Fallback for single day (backward compatibility)
                    document.getElementById('edit_day_' + assignment.day_of_week).checked = true;
                }
                
                // Show class and lecturer modules
                showEditClassModules(assignment.class_id);
                showEditLecturerModules(assignment.teacher_id);
                
                if (editAssignmentModal) {
                    editAssignmentModal.show();
                } else {
                    console.error('editAssignmentModal is null');
                }
            } else {
                alert('Error loading assignment: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading assignment details: ' + error.message);
        });
}

function submitEditAssignment() {
    const form = document.getElementById('editAssignmentForm');
    if (form) {
        // Validate that at least one day is selected
        const daysCheckboxes = document.querySelectorAll('.edit_days_checkbox:checked');
        if (daysCheckboxes.length === 0) {
            const daysError = document.getElementById('edit_days_error');
            if (daysError) {
                daysError.classList.remove('d-none');
            }
            return;
        }
        // Validate date range
        const startDate = new Date(document.getElementById('edit_start_date').value);
        const endDate = new Date(document.getElementById('edit_end_date').value);
        if (startDate > endDate) {
            alert('Start date must be before end date');
            return;
        }
        form.submit();
    }
}

function submitAssignmentForm() {
    const form = document.getElementById('assignmentForm');
    if (form) {
        // Validate that at least one day is selected
        const daysCheckboxes = document.querySelectorAll('.days-checkbox:checked');
        if (daysCheckboxes.length === 0) {
            const daysError = document.getElementById('days-error');
            if (daysError) {
                daysError.classList.remove('d-none');
            }
            return;
        }
        form.submit();
    }
}

function confirmDeleteAssignment(assignmentId, moduleCode, className) {
    console.log('confirmDeleteAssignment called with:', assignmentId, moduleCode, className);
    console.log('Form element:', document.getElementById('deleteAssignmentForm'));
    if (confirm('Are you sure you want to delete ALL assignments for this module?\n\nModule: ' + moduleCode + '\nClass: ' + className + '\n\nThis will remove the module from all days (Monday through Sunday) for this class.\nThis action cannot be undone.')) {
        const form = document.getElementById('deleteAssignmentForm');
        console.log('Setting form action and submitting...');
        form.action = 'modules.php?action=delete_assignment&tab=assignments';
        document.getElementById('deleteAssignmentId').value = assignmentId;
        console.log('Form action set to:', form.action);
        console.log('Assignment ID set to:', document.getElementById('deleteAssignmentId').value);
        form.submit();
    }
}

// Event delegation for button clicks - attach at document level
document.addEventListener('click', function(e) {
    // View button click handler
    if (e.target.closest('.view-assignment-btn')) {
        const btn = e.target.closest('.view-assignment-btn');
        loadAssignmentDetails(
            btn.dataset.id,
            btn.dataset.moduleCode,
            btn.dataset.moduleName,
            btn.dataset.className,
            btn.dataset.teacherName,
            btn.dataset.days,
            btn.dataset.startTime,
            btn.dataset.endTime,
            btn.dataset.roomName,
            btn.dataset.semester,
            btn.dataset.academicYear
        );
        e.preventDefault();
    }
    
    // Edit button click handler
    if (e.target.closest('.edit-assignment-btn')) {
        const btn = e.target.closest('.edit-assignment-btn');
        const assignmentId = btn.getAttribute('data-assignment-id');
        loadAssignmentForEdit(assignmentId);
        e.preventDefault();
    }
    
    // Delete button click handler
    if (e.target.closest('.delete-assignment-btn')) {
        const btn = e.target.closest('.delete-assignment-btn');
        const assignmentId = btn.getAttribute('data-assignment-id');
        const moduleCode = btn.getAttribute('data-module-code');
        const className = btn.getAttribute('data-class-name');
        console.log('Delete button clicked via event delegation:', assignmentId, moduleCode, className);
        confirmDeleteAssignment(assignmentId, moduleCode, className);
        e.preventDefault();
    }
});

// Modal instances
var viewAssignmentModal = null;
var editAssignmentModal = null;
var assignModuleModal = null;

// Initialize modals on page load
document.addEventListener('DOMContentLoaded', function() {
    const viewModalEl = document.getElementById('viewAssignmentModal');
    const editModalEl = document.getElementById('editAssignmentModal');
    const assignModalEl = document.getElementById('assignModuleModal');
    
    if (viewModalEl && typeof bootstrap !== 'undefined') {
        viewAssignmentModal = new bootstrap.Modal(viewModalEl);
    }
    if (editModalEl && typeof bootstrap !== 'undefined') {
        editAssignmentModal = new bootstrap.Modal(editModalEl);
    }
    if (assignModalEl && typeof bootstrap !== 'undefined') {
        assignModuleModal = new bootstrap.Modal(assignModalEl);
        
        // Add event listener for when modal is shown
        assignModalEl.addEventListener('shown.bs.modal', function () {
            // Load initial room list (all rooms)
            const roomSelect = document.getElementById('room_id');
            if (roomSelect) {
                // Reset to show all available rooms from PHP
                roomSelect.innerHTML = '<option value="">-- Select Room --</option>';
                <?php foreach ($rooms as $room): ?>
                <?php if ($room['status'] === 'active'): ?>
                roomSelect.innerHTML += '<option value="<?php echo $room['id']; ?>"><?php echo htmlspecialchars($room['name'] . ' - ' . $room['number'] . ' (Capacity: ' . $room['capacity'] . ')'); ?></option>';
                <?php endif; ?>
                <?php endforeach; ?>
                console.log('Assign modal opened, room list populated');
            }
        });
    }
    
    // Reset forms when modals are hidden
    if (viewModalEl) {
        viewModalEl.addEventListener('hidden.bs.modal', function() {
            // Reset view modal content if needed
        });
    }
    if (editModalEl) {
        editModalEl.addEventListener('hidden.bs.modal', function() {
            // Reset edit form
            document.getElementById('editAssignmentForm').reset();
        });
    }
    if (assignModalEl) {
        assignModalEl.addEventListener('hidden.bs.modal', function() {
            // Reset assign form
            document.getElementById('assignmentForm').reset();
            toggleTimeMode(); // Reset time mode
        });
    }
    
    toggleTimeMode();
    
    // Add form validation to assignment form
    const assignmentForm = document.getElementById('assignmentForm');
    if (assignmentForm) {
        assignmentForm.addEventListener('submit', validateAssignmentForm);
    }
    
    // Validate date range on input change
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    if (startDateInput && endDateInput) {
        startDateInput.addEventListener('change', function() {
            validateDateRange();
            loadAvailableRooms();
        });
        endDateInput.addEventListener('change', function() {
            validateDateRange();
            loadAvailableRooms();
        });
    }
    
    // Load available rooms when time changes
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    if (startTimeInput && endTimeInput) {
        startTimeInput.addEventListener('change', loadAvailableRooms);
        endTimeInput.addEventListener('change', loadAvailableRooms);
    }
    
    // Load available rooms when preset slot changes
    const presetSlot = document.getElementById('preset_slot');
    if (presetSlot) {
        presetSlot.addEventListener('change', function() {
            fillTimeFromSlot();
            setTimeout(loadAvailableRooms, 100); // Delay to allow time to be filled
        });
    }
    
    // Load available rooms when days are selected
    const dayCheckboxes = document.querySelectorAll('.days-checkbox');
    dayCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            // Add a small delay to ensure all checkboxes are updated
            setTimeout(loadAvailableRooms, 50);
        });
    });
    
    // Also trigger room load when academic year or semester changes
    const academicYearSelect = document.getElementById('academic_year');
    const semesterSelect = document.getElementById('semester');
    if (academicYearSelect) {
        academicYearSelect.addEventListener('change', loadAvailableRooms);
    }
    if (semesterSelect) {
        semesterSelect.addEventListener('change', loadAvailableRooms);
    }
    
    // Edit teacher change
    const editTeacherSelect = document.getElementById('edit_teacher_id');
    if (editTeacherSelect) {
        editTeacherSelect.addEventListener('change', function() {
            showEditLecturerModules(this.value);
        });
    }
    
    // Load available rooms for edit modal when days are selected
    const editDayCheckboxes = document.querySelectorAll('.edit_days_checkbox');
    editDayCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            setTimeout(loadEditAvailableRooms, 50);
        });
    });
    
    // Load available rooms for edit modal when time changes
    const editStartTimeInput = document.getElementById('edit_start_time');
    const editEndTimeInput = document.getElementById('edit_end_time');
    if (editStartTimeInput && editEndTimeInput) {
        editStartTimeInput.addEventListener('change', loadEditAvailableRooms);
        editEndTimeInput.addEventListener('change', loadEditAvailableRooms);
    }
    
    // Load available rooms for edit modal when dates change
    const editStartDateInput = document.getElementById('edit_start_date');
    const editEndDateInput = document.getElementById('edit_end_date');
    if (editStartDateInput && editEndDateInput) {
        editStartDateInput.addEventListener('change', loadEditAvailableRooms);
        editEndDateInput.addEventListener('change', loadEditAvailableRooms);
    }
    
    // Load available rooms for edit modal when preset slot changes
    const editPresetSlot = document.getElementById('edit_preset_slot');
    if (editPresetSlot) {
        editPresetSlot.addEventListener('change', function() {
            fillEditTimeFromSlot();
            setTimeout(loadEditAvailableRooms, 100);
        });
    }
    
    // Initialize DataTable
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        $('#assignmentsTable').DataTable({
            responsive: true,
            pageLength: 10,
            order: [[0, 'asc']],
            language: {
                search: "Search assignments:",
                lengthMenu: "Show _MENU_ assignments per page",
                info: "Showing _START_ to _END_ of _TOTAL_ assignments",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>