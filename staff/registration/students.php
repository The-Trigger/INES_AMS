<?php
$pageTitle = 'Student Management';
$pageSubtitle = 'Manage students in your department';

// Initialize before header to allow redirects
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$step = $_GET['step'] ?? 1;
$studentId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Will be set by header.php
$departmentId = null;

// Handle form submissions (BEFORE header include to allow redirects)
if ($_POST && $action === 'add' && isset($_POST['final_submit'])) {
    // Load header early to get department ID
    ob_start();
    require_once '../includes/header.php';
    // Check if user is director_academics (has access to all departments)
    if (strtolower($userRole) === 'director_academics') {
        $departmentId = null; // null means all departments
        $departmentData = null;
    } elseif (isset($hodSecurity) && $hodSecurity) {
        $departmentId = $hodSecurity->getDepartmentId();
        $departmentData = $hodSecurity->getDepartmentData();
    } else {
        $_SESSION['toast_message'] = 'Access denied. Invalid role or security context.';
        $_SESSION['toast_type'] = 'error';
        header('Location: index.php');
        exit;
    }
    ob_end_clean();
    
    try {
        // Get core fields from multi-step form
        $email = sanitize($_SESSION['student_form']['school_email']);
        $username = sanitize($_SESSION['student_form']['username'] ?? '');
        $rawPassword = $_SESSION['student_form']['password'] ?? '';
        $confirmPassword = $_SESSION['student_form']['confirm_password'] ?? '';

        // Fallback: generate username from email if not provided
        if (!$username) {
            $username = explode('@', $email)[0];
        }

        // Password handling: if both empty, use default; otherwise validate
        if (!$rawPassword && !$confirmPassword) {
            $rawPassword = $confirmPassword = 'ines@2003';
        } else {
            if (!$rawPassword || !$confirmPassword) {
                $_SESSION['toast_message'] = 'Please enter and confirm the password';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php?action=add&step=1');
                exit;
            }

            if (strlen($rawPassword) < 6) {
                $_SESSION['toast_message'] = 'Password must be at least 6 characters';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php?action=add&step=1');
                exit;
            }

            if ($rawPassword !== $confirmPassword) {
                $_SESSION['toast_message'] = 'Password and Confirm Password do not match';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php?action=add&step=1');
                exit;
            }
        }

        // Check if email already exists
        $existingUser = $db->fetchRow("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existingUser) {
            $_SESSION['toast_message'] = 'Email address already exists in the system';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=add&step=1');
            exit;
        }
        
        // Check if username already exists
        $existingUsername = $db->fetchRow("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existingUsername) {
            $username = $username . rand(100, 999);
        }
        
        // Check if registration number already exists
        $registrationNumber = sanitize($_SESSION['student_form']['student_id']);
        $existingStudent = $db->fetchRow("SELECT id FROM students WHERE registration_number = ?", [$registrationNumber]);
        if ($existingStudent) {
            $_SESSION['toast_message'] = 'Student ID/Registration number already exists';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=add&step=1');
            exit;
        }
        
        // Validate that selected class belongs to HoD's department (skip for director_academics)
        $classId = (int)$_SESSION['student_form']['class_id'];
        if (strtolower($userRole) !== 'director_academics' && isset($hodSecurity) && $hodSecurity) {
            if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
                $_SESSION['toast_message'] = 'Invalid class selection';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php?action=add&step=2');
                exit;
            }
        }
        
        // Get department_id from class if director_academics
        if ($departmentId === null) {
            $classData = $db->fetchRow("SELECT department_id FROM classes WHERE id = ?", [$classId]);
            $departmentId = $classData['department_id'] ?? null;
        }
        
        // Handle optional avatar upload
        $avatarPath = null;
        if (!empty($_FILES['avatar']['name']) && isset($_FILES['avatar']['tmp_name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = dirname(__DIR__) . '/uploads/profiles/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $safeExtension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));
            if ($safeExtension) {
                $filename = 'student_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
                $targetPath = $uploadDir . $filename;
                if (@move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                    $avatarPath = 'uploads/profiles/' . $filename;
                }
            }
        }

        // Create user account first
        $userData = [
            'username' => $username,
            'email' => $email,
            'password' => password_hash($rawPassword, PASSWORD_DEFAULT),
            'role' => 'student',
            'first_name' => sanitize($_SESSION['student_form']['first_name']),
            'last_name' => sanitize($_SESSION['student_form']['last_name']),
            'phone' => sanitize($_SESSION['student_form']['phone']),
            'personal_email' => sanitize($_SESSION['student_form']['personal_email'] ?? ''),
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ];
        if ($avatarPath) {
            $userData['avatar'] = $avatarPath;
        }
        
        $userId = $db->insert('users', $userData);
        
        if ($userId) {
            $assignedStatus = $_SESSION['student_form']['assigned_status'] ?? 'not_assigned';

            $data = [
                'user_id' => $userId,
                'registration_number' => sanitize($_SESSION['student_form']['student_id']),
                'rfid_tag' => sanitize($_SESSION['student_form']['rfid_tag']),
                'fingerprint_id' => sanitize($_SESSION['student_form']['fingerprint_id']),
                'qr_code' => sanitize($_SESSION['student_form']['qr_code'] ?? ''),
                'attendance_method' => sanitize($_SESSION['student_form']['attendance_method']),
                'class_id' => $classId,
                'department_id' => $departmentId,
                'year_of_study' => (int)$_SESSION['student_form']['year_of_study'],
                'admission_date' => sanitize($_SESSION['student_form']['enrollment_date']),
                'status' => 'active',
                'assigned_status' => $assignedStatus,
                'created_at' => date('Y-m-d H:i:s')
            ];

            // Get faculty_id from department
            $facultyId = null;
            if ($departmentId) {
                $deptData = $db->fetchRow("SELECT faculty_id FROM departments WHERE id = ?", [$departmentId]);
                $facultyId = $deptData['faculty_id'] ?? null;
            } elseif (isset($_SESSION['student_form']['faculty_id'])) {
                $facultyId = (int)$_SESSION['student_form']['faculty_id'];
            }
            
            $data['faculty_id'] = $facultyId;

            if ($db->insert('students', $data)) {
                unset($_SESSION['student_form']);
                $_SESSION['toast_message'] = 'Student created successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: students.php');
                exit;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_POST && $action === 'delete' && isset($_POST['student_id'], $_POST['user_id'])) {
    try {
        $studentIdToDelete = (int)$_POST['student_id'];
        $userIdToDelete = (int)$_POST['user_id'];

        // Delete student record first (if it still exists)
        $db->delete('students', 'id = ?', [$studentIdToDelete]);

        // Then delete the related user account
        if ($db->delete('users', 'id = ?', [$userIdToDelete])) {
            $_SESSION['toast_message'] = 'Student deleted successfully';
            $_SESSION['toast_type'] = 'success';
        } else {
            $_SESSION['toast_message'] = 'Failed to delete student';
            $_SESSION['toast_type'] = 'error';
        }

        header('Location: students.php');
        exit;
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_POST && $action === 'edit' && $studentId) {
    // Load header early to get department ID
    ob_start();
    require_once '../includes/header.php';
    // Check if user is director_academics (has access to all departments)
    if (strtolower($userRole) === 'director_academics') {
        $departmentId = null; // null means all departments
        $departmentData = null;
    } elseif (isset($hodSecurity) && $hodSecurity) {
        $departmentId = $hodSecurity->getDepartmentId();
        $departmentData = $hodSecurity->getDepartmentData();
    } else {
        $_SESSION['toast_message'] = 'Access denied. Invalid role or security context.';
        $_SESSION['toast_type'] = 'error';
        header('Location: index.php');
        exit;
    }
    ob_end_clean();

    try {
        // Validate that student belongs to HoD's department (skip for director_academics)
        if (strtolower($userRole) !== 'director_academics' && isset($hodSecurity) && $hodSecurity) {
            if (!$hodSecurity->validateDepartmentResource('student', $studentId)) {
                $_SESSION['toast_message'] = 'Access denied: Student not in your department';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php');
                exit;
            }
        }

        // Validate that selected class belongs to HoD's department (skip for director_academics)
        $classId = (int)$_POST['class_id'];
        if (strtolower($userRole) !== 'director_academics' && isset($hodSecurity) && $hodSecurity) {
            if (!$hodSecurity->validateDepartmentResource('class', $classId)) {
                $_SESSION['toast_message'] = 'Invalid class selection';
                $_SESSION['toast_type'] = 'error';
                header('Location: students.php?action=edit&id=' . $studentId);
                exit;
            }
        }
        
        // Get department_id from class if director_academics
        if ($departmentId === null) {
            $classData = $db->fetchRow("SELECT department_id FROM classes WHERE id = ?", [$classId]);
            $departmentId = $classData['department_id'] ?? null;
        }

        // Update user account first
        $userData = [
            'email' => sanitize($_POST['school_email']),
            'first_name' => sanitize($_POST['first_name']),
            'last_name' => sanitize($_POST['last_name']),
            'phone' => sanitize($_POST['phone']),
            'personal_email' => sanitize($_POST['personal_email'] ?? ''),
            'status' => sanitize($_POST['status'])
        ];

        // Handle optional avatar upload on edit
        if (!empty($_FILES['avatar']['name']) && isset($_FILES['avatar']['tmp_name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = dirname(__DIR__) . '/uploads/profiles/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $safeExtension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));
            if ($safeExtension) {
                $filename = 'student_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
                $targetPath = $uploadDir . $filename;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                    $userData['avatar'] = 'uploads/profiles/' . $filename;
                    $_SESSION['toast_message'] = 'Student updated successfully. Photo uploaded.';
                } else {
                    $_SESSION['toast_message'] = 'Student updated but photo upload failed.';
                    $_SESSION['toast_type'] = 'warning';
                }
            }
        }

        $userUpdateResult = $db->update('users', $userData, 'id = :id', [':id' => $_POST['user_id']]);
        
        if (!$userUpdateResult) {
            $_SESSION['toast_message'] = 'Failed to update user information';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=edit&id=' . $studentId);
            exit;
        }

        // Get faculty_id from department or form
        $facultyId = null;
        if ($departmentId) {
            $deptData = $db->fetchRow("SELECT faculty_id FROM departments WHERE id = ?", [$departmentId]);
            $facultyId = $deptData['faculty_id'] ?? null;
        } elseif (isset($_POST['faculty_id'])) {
            $facultyId = (int)$_POST['faculty_id'];
        }

        // Update student data
        $data = [
            'registration_number' => sanitize($_POST['student_id']),
            'rfid_tag' => sanitize($_POST['rfid_tag']),
            'fingerprint_id' => sanitize($_POST['fingerprint_id']),
            'qr_code' => sanitize($_POST['qr_code'] ?? ''),
            'attendance_method' => sanitize($_POST['attendance_method']),
            'class_id' => $classId,
            'department_id' => $departmentId,
            'faculty_id' => $facultyId,
            'year_of_study' => (int)$_POST['year_of_study'],
            'admission_date' => sanitize($_POST['enrollment_date']), // Form field is enrollment_date, DB column is admission_date
            'status' => sanitize($_POST['status'])
        ];

        // Debug: Log the data being updated
        error_log('Student update data: ' . print_r($data, true));
        error_log('Student ID: ' . $studentId);

        $result = $db->update('students', $data, 'id = :id', [':id' => $studentId]);
        
        error_log('Update result (row count): ' . $result);
        
        if ($result > 0) {
            $_SESSION['toast_message'] = 'Student updated successfully';
            $_SESSION['toast_type'] = 'success';
            header('Location: students.php');
            exit;
        } elseif ($result === 0) {
            $_SESSION['toast_message'] = 'No changes were made to student data';
            $_SESSION['toast_type'] = 'info';
            header('Location: students.php');
            exit;
        } else {
            error_log('Student update failed for ID: ' . $studentId);
            $_SESSION['toast_message'] = 'Failed to update student data. Please check all required fields.';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php?action=edit&id=' . $studentId);
            exit;
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_POST && $action === 'import') {
    // Handle CSV import
    ob_start();
    require_once '../includes/header.php';
    // Check if user is director_academics (has access to all departments)
    if (strtolower($userRole) === 'director_academics') {
        $departmentId = null;
        $departmentData = null;
    } elseif (isset($hodSecurity) && $hodSecurity) {
        $departmentId = $hodSecurity->getDepartmentId();
        $departmentData = $hodSecurity->getDepartmentData();
    } else {
        $_SESSION['toast_message'] = 'Access denied. Invalid role or security context.';
        $_SESSION['toast_type'] = 'error';
        header('Location: index.php');
        exit;
    }
    ob_end_clean();

    try {
        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload failed. Please select a valid CSV file.');
        }

        $file = $_FILES['import_file'];
        
        // Validate file type
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($fileExtension !== 'csv') {
            throw new Exception('Invalid file type. Only CSV files are allowed.');
        }

        // Validate file size (5MB max)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('File size exceeds 5MB limit.');
        }

        // Read CSV file
        $handle = fopen($file['tmp_name'], 'r');
        if ($handle === false) {
            throw new Exception('Failed to read the uploaded file.');
        }

        // Read header row
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new Exception('Invalid CSV file format. Could not read headers.');
        }

        // Normalize headers (trim and lowercase)
        $headers = array_map('trim', array_map('strtolower', $headers));
        
        // Required columns
        $requiredColumns = ['first name', 'last name', 'email', 'registration number', 'department name', 'class name'];
        $missingColumns = [];
        foreach ($requiredColumns as $col) {
            if (!in_array($col, $headers)) {
                $missingColumns[] = $col;
            }
        }
        
        if (!empty($missingColumns)) {
            fclose($handle);
            throw new Exception('Missing required columns: ' . implode(', ', $missingColumns));
        }

        // Get column indices
        $colIndices = [];
        foreach ($requiredColumns as $col) {
            $colIndices[$col] = array_search($col, $headers);
        }
        
        // Optional columns
        $optionalColumns = ['phone', 'personal email', 'year of study', 'attendance method'];
        foreach ($optionalColumns as $col) {
            $idx = array_search($col, $headers);
            if ($idx !== false) {
                $colIndices[$col] = $idx;
            }
        }

        // Process rows
        $successCount = 0;
        $errorCount = 0;
        $errors = [];
        $rowNum = 1; // Start at 1 (header is row 0)

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            try {
                // Extract data
                $firstName = trim($row[$colIndices['first name']] ?? '');
                $lastName = trim($row[$colIndices['last name']] ?? '');
                $email = trim($row[$colIndices['email']] ?? '');
                $registrationNumber = trim($row[$colIndices['registration number']] ?? '');
                $departmentName = trim($row[$colIndices['department name']] ?? '');
                $className = trim($row[$colIndices['class name']] ?? '');
                $phone = isset($colIndices['phone']) ? trim($row[$colIndices['phone']] ?? '') : '';
                $personalEmail = isset($colIndices['personal email']) ? trim($row[$colIndices['personal email']] ?? '') : '';
                $yearOfStudy = isset($colIndices['year of study']) ? (int)trim($row[$colIndices['year of study']] ?? '') : 1;
                $attendanceMethod = isset($colIndices['attendance method']) ? trim($row[$colIndices['attendance method']] ?? '') : 'rfid';

                // Validate required fields
                if (empty($firstName) || empty($lastName) || empty($email) || empty($registrationNumber) || empty($departmentName) || empty($className)) {
                    throw new Exception('Missing required fields');
                }

                // Validate email format
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Invalid email format: ' . $email);
                }

                // Check if email already exists
                $existingUser = $db->fetchRow("SELECT id FROM users WHERE email = ?", [$email]);
                if ($existingUser) {
                    throw new Exception('Email already exists: ' . $email);
                }

                // Check if registration number already exists
                $existingStudent = $db->fetchRow("SELECT id FROM students WHERE registration_number = ?", [$registrationNumber]);
                if ($existingStudent) {
                    throw new Exception('Registration number already exists: ' . $registrationNumber);
                }

                // Find department by name
                $deptQuery = "SELECT id, faculty_id FROM departments WHERE name = ? AND status = 'active'";
                $deptParams = [$departmentName];
                
                // If department_head, restrict to their department
                if ($departmentId !== null) {
                    $deptQuery .= " AND id = ?";
                    $deptParams[] = $departmentId;
                }
                
                $deptData = $db->fetchRow($deptQuery, $deptParams);
                if (!$deptData) {
                    throw new Exception('Department not found: ' . $departmentName);
                }
                
                $selectedDepartmentId = $deptData['id'];
                $facultyId = $deptData['faculty_id'];

                // Find class by name and department
                $classData = $db->fetchRow("SELECT id FROM classes WHERE name = ? AND department_id = ? AND status = 'active'", [$className, $selectedDepartmentId]);
                if (!$classData) {
                    throw new Exception('Class not found: ' . $className . ' in department ' . $departmentName);
                }
                
                $classId = $classData['id'];

                // Generate username from email
                $username = explode('@', $email)[0];
                $existingUsername = $db->fetchRow("SELECT id FROM users WHERE username = ?", [$username]);
                if ($existingUsername) {
                    $username = $username . rand(100, 999);
                }

                // Default password
                $defaultPassword = 'ines@2003';

                // Create user account
                $userData = [
                    'username' => $username,
                    'email' => $email,
                    'password' => password_hash($defaultPassword, PASSWORD_DEFAULT),
                    'role' => 'student',
                    'first_name' => sanitize($firstName),
                    'last_name' => sanitize($lastName),
                    'phone' => sanitize($phone),
                    'personal_email' => sanitize($personalEmail),
                    'faculty_id' => $facultyId,
                    'department_id' => $selectedDepartmentId,
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ];

                $userId = $db->insert('users', $userData);
                
                if (!$userId) {
                    throw new Exception('Failed to create user account');
                }

                // Create student record
                $studentData = [
                    'user_id' => $userId,
                    'registration_number' => sanitize($registrationNumber),
                    'rfid_tag' => '',
                    'fingerprint_id' => '',
                    'qr_code' => '',
                    'attendance_method' => sanitize($attendanceMethod),
                    'class_id' => $classId,
                    'department_id' => $selectedDepartmentId,
                    'faculty_id' => $facultyId,
                    'year_of_study' => $yearOfStudy,
                    'admission_date' => date('Y-m-d'),
                    'status' => 'active',
                    'assigned_status' => 'not_assigned',
                    'created_at' => date('Y-m-d H:i:s')
                ];

                if ($db->insert('students', $studentData)) {
                    $successCount++;
                } else {
                    // Rollback: delete user if student creation fails
                    $db->delete('users', 'id = ?', [$userId]);
                    throw new Exception('Failed to create student record');
                }

            } catch (Exception $e) {
                $errorCount++;
                $errors[] = "Row $rowNum: " . $e->getMessage();
            }
        }

        fclose($handle);

        // Set success/error message
        if ($successCount > 0) {
            $message = "Successfully imported $successCount student(s).";
            if ($errorCount > 0) {
                $message .= " $errorCount error(s) occurred.";
            }
            $_SESSION['toast_message'] = $message;
            $_SESSION['toast_type'] = $successCount > 0 && $errorCount === 0 ? 'success' : 'warning';
        } else {
            $_SESSION['toast_message'] = "Import failed. No students were imported. Errors: " . implode('; ', array_slice($errors, 0, 5));
            $_SESSION['toast_type'] = 'error';
        }

        // Store errors in session if any
        if (!empty($errors)) {
            $_SESSION['import_errors'] = $errors;
        }

        header('Location: students.php');
        exit;

    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Import Error: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
        header('Location: students.php');
        exit;
    }
} elseif ($action === 'download_template') {
    // Generate and download CSV template
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="student_import_template.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Write header row
    fputcsv($output, [
        'First Name',
        'Last Name',
        'Email',
        'Registration Number',
        'Department Name',
        'Class Name',
        'Phone',
        'Personal Email',
        'Year of Study',
        'Attendance Method'
    ]);
    
    // Write sample row
    fputcsv($output, [
        'John',
        'Doe',
        'john.doe@example.com',
        'STU2024001',
        'Computer Science',
        'Year 1',
        '1234567890',
        'john.personal@example.com',
        '1',
        'rfid'
    ]);
    
    fclose($output);
    exit;
} elseif ($_POST && $action === 'add') {
    if (!isset($_SESSION['student_form'])) {
        $_SESSION['student_form'] = [];
    }

    foreach ($_POST as $key => $value) {
        $_SESSION['student_form'][$key] = $value;
    }

    // Redirect to next step
    if ($step < 3) {
        $nextStep = $step + 1;
        header('Location: students.php?action=add&step=' . $nextStep);
        exit;
    }
}

// Now load header normally
require_once '../includes/header.php';

// Check if user is director_academics (has access to all departments)
if (strtolower($userRole) === 'director_academics') {
    $departmentId = null; // null means all departments
    $departmentData = null;
} elseif (isset($hodSecurity) && $hodSecurity) {
    $departmentId = $hodSecurity->getDepartmentId();
    $departmentData = $hodSecurity->getDepartmentData();
} else {
    // Use JavaScript redirect since headers may have already been sent
    $_SESSION['toast_message'] = 'Access denied. Invalid role or security context.';
    $_SESSION['toast_type'] = 'error';
    echo '<script>window.location.href = "index.php";</script>';
    exit;
}

// Get department-scoped data for forms
$faculties = $db->fetchAll("SELECT * FROM faculties WHERE status = 'active' ORDER BY name");
if ($departmentId === null) {
    // director_academics: get all departments and classes
    $departments = $db->fetchAll("SELECT * FROM departments WHERE status = 'active' ORDER BY name");
    $classes = $db->fetchAll("SELECT * FROM classes WHERE status = 'active' ORDER BY name");
} else {
    // department_head: get only their department
    $departments = $db->fetchAll("SELECT * FROM departments WHERE id = ? AND status = 'active'", [$departmentId]);
    $classes = $db->fetchAll("SELECT * FROM classes WHERE department_id = ? AND status = 'active' ORDER BY name", [$departmentId]);
}

// Get statistics and student data
$students = [];
$stats = [];

// Convert data to JSON for JavaScript
$departmentsJson = '[]';
$classesJson = '[]';
$studentsJson = '[]';

try {
    // For list view - get all students with complete information
    if ($action === 'list') {
        if ($departmentId === null) {
            // director_academics: get all students from all departments
            $students = $db->fetchAll("
                SELECT s.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status, u.last_login,
                       u.avatar,
                       c.name as class_name, d.name as department_name, f.name as faculty_name,
                       s.registration_number as student_id
                FROM students s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN classes c ON s.class_id = c.id
                LEFT JOIN departments d ON s.department_id = d.id
                LEFT JOIN faculties f ON s.faculty_id = f.id
                ORDER BY u.first_name, u.last_name
            ");
        } else {
            // department_head: get students from their department
            $students = $db->fetchAll("
                SELECT s.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status, u.last_login,
                       u.avatar,
                       c.name as class_name, d.name as department_name, f.name as faculty_name,
                       s.registration_number as student_id
                FROM students s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN classes c ON s.class_id = c.id
                LEFT JOIN departments d ON s.department_id = d.id
                LEFT JOIN faculties f ON s.faculty_id = f.id
                WHERE s.department_id = ?
                ORDER BY u.first_name, u.last_name
            ", [$departmentId]);
        }
    }
    
    $departmentsJson = json_encode($departments);
    $classesJson = json_encode($classes);
    $studentsJson = json_encode($students);
    
    // Calculate statistics
    if ($departmentId === null) {
        $stats = [
            'total' => $db->count('students'),
            'active' => $db->count('students s JOIN users u ON s.user_id = u.id', 'u.status = ?', ['active']),
            'inactive' => $db->count('students s JOIN users u ON s.user_id = u.id', 'u.status = ?', ['inactive']),
        ];
        $distinctClassCount = $db->fetchRow("SELECT COUNT(DISTINCT class_id) AS count FROM students WHERE class_id IS NOT NULL");
        $stats['classes'] = $distinctClassCount['count'] ?? 0;
    } else {
        $stats = [
            'total' => $db->count('students', 'department_id = ?', [$departmentId]),
            'active' => $db->count('students s JOIN users u ON s.user_id = u.id', 's.department_id = ? AND u.status = ?', [$departmentId, 'active']),
            'inactive' => $db->count('students s JOIN users u ON s.user_id = u.id', 's.department_id = ? AND u.status = ?', [$departmentId, 'inactive']),
        ];
        $distinctClassCount = $db->fetchRow("SELECT COUNT(DISTINCT class_id) AS count FROM students WHERE department_id = ? AND class_id IS NOT NULL", [$departmentId]);
        $stats['classes'] = $distinctClassCount['count'] ?? 0;
    }
} catch (Exception $e) {
    $students = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'classes' => 0];
    $message = 'Database Error: ' . $e->getMessage();
    $messageType = 'error';
    error_log('Students page error: ' . $e->getMessage());
}

// Get toast message from session
$toastMessage = $_SESSION['toast_message'] ?? '';
$toastType = $_SESSION['toast_type'] ?? '';
unset($_SESSION['toast_message'], $_SESSION['toast_type']);

// Get student for editing
$student = null;
if ($action === 'edit' && $studentId) {
    $student = $db->fetchRow("
        SELECT s.*, u.email, u.first_name, u.last_name, u.phone, u.status as user_status,
               s.registration_number as student_id
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.id = ?
    ", [$studentId]);

    // Validate department ownership (skip for director_academics)
    if (!$student) {
        $_SESSION['toast_message'] = 'Student not found';
        $_SESSION['toast_type'] = 'error';
        header('Location: students.php');
        exit;
    }
    
    if (strtolower($userRole) !== 'director_academics' && isset($hodSecurity) && $hodSecurity) {
        if (!$hodSecurity->validateDepartmentResource('student', $studentId)) {
            $_SESSION['toast_message'] = 'Access denied: Student not in your department';
            $_SESSION['toast_type'] = 'error';
            header('Location: students.php');
            exit;
        }
    }
}
?>

<?php if ($toastMessage): ?>
<div id="toastNotification" class="toast-notification <?php echo $toastType; ?>">
    <i class="fas fa-<?php echo $toastType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
    <span><?php echo htmlspecialchars($toastMessage); ?></span>
</div>
<?php endif; ?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>

<?php
$metricCards = [
    ['label' => 'Total Students', 'value' => $stats['total'], 'icon' => 'fas fa-user-graduate'],
    ['label' => 'Active', 'value' => $stats['active'], 'icon' => 'fas fa-check-circle'],
    ['label' => 'Inactive', 'value' => $stats['inactive'], 'icon' => 'fas fa-pause-circle'],
    ['label' => 'Classes', 'value' => $stats['classes'], 'icon' => 'fas fa-users']
];
?>
<div class="stats-grid">
    <?php foreach ($metricCards as $metric): ?>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="<?php echo $metric['icon']; ?>"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($metric['value']); ?></h3>
            <p><?php echo strtoupper($metric['label']); ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Student Detail Modal -->
<div class="modal fade" id="viewStudentModal" tabindex="-1" aria-labelledby="viewStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewStudentModalLabel"><i class="fas fa-user-graduate text-primary"></i> Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4 align-items-center">
                    <div class="col-md-4 d-flex justify-content-center mb-3 mb-md-0">
                        <div class="student-avatar-large text-center">
                            <img id="modalStudentAvatar" src="../../assets/img/default-avatar.svg" class="rounded-circle" width="160" height="160" alt="Student Avatar">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h6 class="text-secondary">Personal Information</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Name:</strong> <span id="modalStudentName">N/A</span></li>
                            <li><strong>Student ID:</strong> <span id="modalStudentId">N/A</span></li>
                            <li><strong>Email:</strong> <span id="modalStudentEmail">N/A</span></li>
                            <li><strong>Personal Email:</strong> <span id="modalStudentPersonalEmail">N/A</span></li>
                            <li><strong>Phone:</strong> <span id="modalStudentPhone">N/A</span></li>
                            <li><strong>Status:</strong> <span id="modalStudentStatus" class="badge">N/A</span></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-secondary">Academic Information</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Faculty:</strong> <span id="modalStudentFaculty">N/A</span></li>
                            <li><strong>Department:</strong> <span id="modalStudentDepartment">N/A</span></li>
                            <li><strong>Class:</strong> <span id="modalStudentClass">N/A</span></li>
                            <li><strong>Year:</strong> <span id="modalStudentYear">N/A</span></li>
                            <li><strong>Attendance Method:</strong> <span id="modalStudentAttendance">N/A</span></li>
                            <li><strong>Enrollment Date:</strong> <span id="modalStudentEnrollment">N/A</span></li>
                        </ul>
                    </div>
                </div>
                <div class="row g-4 mt-3">
                    <div class="col-md-6">
                        <h6 class="text-secondary">Attendance IDs</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>RFID Tag:</strong> <span id="modalStudentRFID">Not set</span></li>
                            <li><strong>Fingerprint ID:</strong> <span id="modalStudentFingerprint">Not set</span></li>
                            <li><strong>QR Code:</strong> <span id="modalStudentQR">Not set</span></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-secondary">Account Activity</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Last Login:</strong> <span id="modalStudentLastLogin">Never</span></li>
                            <li><strong>Created At:</strong> <span id="modalStudentCreatedAt">N/A</span></li>
                            <li><strong>Updated At:</strong> <span id="modalStudentUpdatedAt">N/A</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="modalEditLink" class="btn btn-primary"><i class="fas fa-edit"></i> Edit Student</a>
            </div>
        </div>
    </div>
</div>

<!-- Import Students Modal -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importModalLabel">
                    <i class="fas fa-file-import"></i> Import Students from CSV
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="students.php" method="POST" enctype="multipart/form-data" id="importForm">
                <input type="hidden" name="action" value="import">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <strong>Instructions:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Upload a CSV file with student data</li>
                            <li>Required columns: First Name, Last Name, Email, Registration Number, Department Name, Class Name</li>
                            <li>Optional columns: Phone, Personal Email, Year of Study, Attendance Method</li>
                            <li><a href="?action=download_template" class="alert-link">Download CSV Template</a></li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <label for="importFile" class="form-label">Select CSV File</label>
                        <input type="file" class="form-control" id="importFile" name="import_file" accept=".csv" required>
                        <small class="form-text text-muted">Only CSV files are allowed. Maximum file size: 5MB</small>
                    </div>

                    <div id="importPreview" class="d-none">
                        <h6>Preview (first 5 rows):</h6>
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-bordered" id="previewTable">
                                <thead class="table-light"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <div id="importErrors" class="alert alert-danger d-none mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="importSubmitBtn">
                        <i class="fas fa-upload"></i> Import Students
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-user-graduate"></i> Student Management<?php echo $departmentData ? ' - ' . htmlspecialchars($departmentData['name']) : ''; ?>
        </h5>
        <div class="d-flex gap-2 align-items-center">
            <select class="form-select form-select-sm" id="filterDepartment" style="min-width: 180px;">
                <option value="">All Departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select form-select-sm" id="filterClass" style="min-width: 180px;">
                <option value="">All Classes</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#importModal">
                <i class="fas fa-file-import"></i> Import Students
            </button>
            <a href="?action=add&step=1" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add Student
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="studentsTable">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Student ID</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Attendance</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr data-class="<?php echo $student['class_id']; ?>" data-department="<?php echo $student['department_id']; ?>">
                        <td>
                            <?php if (!empty($student['avatar'])): ?>
                            <img src="../../<?php echo htmlspecialchars($student['avatar']); ?>"
                                 alt="Avatar" class="rounded-circle" width="40" height="40">
                            <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                        <td><?php echo htmlspecialchars($student['department_name'] ?? 'N/A'); ?></td>
                        <td>
                            <?php if ($student['rfid_tag']): ?>
                                <span class="badge bg-success" title="RFID: <?php echo $student['rfid_tag']; ?>">
                                    <i class="fas fa-id-card"></i> RFID
                                </span>
                            <?php elseif ($student['fingerprint_id']): ?>
                                <span class="badge bg-info" title="Fingerprint ID: <?php echo $student['fingerprint_id']; ?>">
                                    <i class="fas fa-fingerprint"></i> FP
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?php echo ucfirst($student['attendance_method'] ?? 'RFID'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($student['user_status'] === 'active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end actions-cell">
                            <div class="action-pill-group">
                                <button type="button" class="action-pill action-pill-view" title="View"
                                        onclick="viewStudent(<?php echo $student['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="action-pill action-pill-edit" title="Edit"
                                        onclick="location.href='?action=edit&id=<?php echo $student['id']; ?>'">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="action-pill action-pill-delete" title="Delete"
                                        onclick="deleteStudent(<?php echo $student['id']; ?>, <?php echo $student['user_id']; ?>)">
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

<style>
.stats-card {
    border-left: 4px solid #28a745;
    transition: all 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.stats-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #a73728ff, #f7fd52ff);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: auto;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.avatar-placeholder {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #f8f9fa;
    border: 2px solid #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    color: #6c757d;
    font-size: 14px;
    font-weight: 600;
}

.action-pill-group {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    background-color: #f2f3f5;
    padding: 0.25rem 0.55rem;
    border-radius: 12px;
}
.action-pill {
    width: 34px;
    height: 34px;
    border: none;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.action-pill i {
    pointer-events: none;
}
.action-pill-view {
    background-color: #11c5e8;
    color: #012132;
}
.action-pill-edit {
    background-color: #ffc107;
    color: #3d2c00;
}
.action-pill-delete {
    background-color: #f44336;
    color: #fff;
}
.action-pill:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
}

.toast-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 8px;
    color: white;
    font-weight: 500;
    z-index: 9999;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    animation: slideIn 0.3s ease-out;
}

.toast-notification.success {
    background: #28a745;
}

.toast-notification.error {
    background: #dc3545;
}

@keyframes slideIn {
    from {
        transform: translateX(400px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOut {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(400px);
        opacity: 0;
    }
}
</style>

<script>
if (typeof $ !== 'undefined') {
    $(document).ready(function() {
        if ($.fn.DataTable) {
            $('#studentsTable').DataTable({
                order: [[0, 'asc']],
                pageLength: 25
            });
        }

        const studentModalEl = document.getElementById('studentViewModal');
        let studentModalInstance = null;
        if (studentModalEl && typeof bootstrap !== 'undefined') {
            studentModalInstance = new bootstrap.Modal(studentModalEl);
        }

        $('#studentsTable').on('click', '.student-view-btn', function () {
            const btn = this;
            document.getElementById('studentViewName').textContent = btn.dataset.studentName || '';
            document.getElementById('studentViewReg').textContent = btn.dataset.studentReg || '';
            document.getElementById('studentViewEmail').textContent = btn.dataset.studentEmail || '';
            document.getElementById('studentViewPersonalEmail').textContent = btn.dataset.studentPersonalEmail || 'N/A';
            document.getElementById('studentViewPhone').textContent = btn.dataset.studentPhone || 'N/A';
            document.getElementById('studentViewClass').textContent = btn.dataset.studentClass ? btn.dataset.studentClass + ' (' + (btn.dataset.studentClassCode || '') + ')' : '';
            document.getElementById('studentViewYear').textContent = btn.dataset.studentYear ? 'Year ' + btn.dataset.studentYear : '';
            document.getElementById('studentViewMethod').textContent = btn.dataset.studentAttendance || '';
            document.getElementById('studentViewStatus').textContent = btn.dataset.studentStatus || '';
            document.getElementById('studentViewAdmission').textContent = btn.dataset.studentAdmission || 'N/A';
            
            // Handle student photo
            const photoDiv = document.getElementById('studentViewPhoto');
            if (btn.dataset.studentAvatar && btn.dataset.studentAvatar !== 'null') {
                photoDiv.innerHTML = `<img src="/INES/${btn.dataset.studentAvatar}" alt="Student Photo" class="img-fluid rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">`;
            } else {
                photoDiv.innerHTML = '<div class="avatar-placeholder-large"><i class="fas fa-user"></i></div>';
            }
            
            if (studentModalInstance) {
                studentModalInstance.show();
            }
        });
    });
}
</script>

<!-- Student View Modal -->
<div class="modal fade" id="studentViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="studentViewName"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <div id="studentViewPhoto" class="mb-3">
                            <!-- Student photo will be displayed here -->
                        </div>
                    </div>
                    <div class="col-md-9">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Reg. Number:</strong> <span id="studentViewReg"></span></p>
                                <p><strong>School Email:</strong> <span id="studentViewEmail"></span></p>
                                <p><strong>Personal Email:</strong> <span id="studentViewPersonalEmail"></span></p>
                                <p><strong>Phone:</strong> <span id="studentViewPhone"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Class:</strong> <span id="studentViewClass"></span></p>
                                <p><strong>Year:</strong> <span id="studentViewYear"></span></p>
                                <p><strong>Attendance Method:</strong> <span id="studentViewMethod"></span></p>
                                <p><strong>Status:</strong> <span id="studentViewStatus"></span></p>
                                <p><strong>Admission Date:</strong> <span id="studentViewAdmission"></span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Ensure modals are visible and closable */
.modal {
    z-index: 1060 !important;
}
.modal-backdrop {
    z-index: 1050 !important;
}
.avatar-placeholder-large {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background-color: #f8f9fa;
    border: 2px solid #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    color: #6c757d;
    font-size: 48px;
}
</style>
<?php elseif ($action === 'view' && $student): ?>
<?php
    $attendanceMethodLabel = ucfirst($student['attendance_method'] ?? 'rfid');
    if (in_array(strtolower($attendanceMethodLabel), ['rfid', 'rfid.qr'])) {
        $attendanceMethodLabel = 'Rfid.qr';
    }
    if ($attendanceMethodLabel === 'Rnd') {
        $attendanceMethodLabel = 'Rnd';
    }
?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white border-bottom">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="card-title mb-0">Student Details</h5>
                <small class="text-muted">Registration: <?php echo htmlspecialchars($student['registration_number']); ?></small>
            </div>
            <div class="d-flex gap-2">
                <a href="students.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to list
                </a>
                <a href="students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-warning">
                    <i class="fas fa-edit"></i> Edit
                </a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="row gy-3">
            <div class="col-md-6">
                <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                <p class="mb-1"><strong>School Email:</strong> <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>"><?php echo htmlspecialchars($student['email']); ?></a></p>
                <p class="mb-1"><strong>Personal Email:</strong> 
                    <?php if (!empty($student['personal_email'])): ?>
                        <a href="mailto:<?php echo htmlspecialchars($student['personal_email']); ?>"><?php echo htmlspecialchars($student['personal_email']); ?></a>
                    <?php else: ?>
                        <span class="text-muted">Not provided</span>
                    <?php endif; ?>
                </p>
                <p class="mb-0"><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?> <span class="text-muted">(<?php echo htmlspecialchars($student['class_code'] ?? ''); ?>)</span></p>
                <p class="mb-1"><strong>Year of Study:</strong> Year <?php echo htmlspecialchars($student['year_of_study'] ?? '1'); ?></p>
                <p class="mb-1"><strong>Attendance Method:</strong> <span class="badge badge-attendance "><?php echo htmlspecialchars($attendanceMethodLabel); ?></span></p>
                <p class="mb-1"><strong>Status:</strong> <span class="badge badge-status <?php echo $student['user_status'] === 'active' ? 'status-active' : 'status-inactive'; ?>">
                    <?php echo ucfirst($student['user_status']); ?></span></p>
                <p class="mb-0"><strong>Admission Date:</strong> <?php echo htmlspecialchars($student['admission_date'] ?? 'N/A'); ?></p>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'add'): ?>
<!-- Multi-step Add Student Form -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-plus text-primary"></i> Add New Student
            </h5>
            <div class="step-indicator">
                <span class="step <?php echo $step >= 1 ? 'active' : ''; ?>">1</span>
                <span class="step <?php echo $step >= 2 ? 'active' : ''; ?>">2</span>
                <span class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</span>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if ($step == 1): ?>
        <!-- Step 1: Personal Info -->
        <h6 class="text-primary mb-3">Step 1: Personal Information</h6>
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="first_name"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['first_name'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="last_name"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['last_name'] ?? ''); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">School Email *</label>
                        <input type="email" class="form-control" name="school_email"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['school_email'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Personal Email (optional)</label>
                        <input type="email" class="form-control" name="personal_email"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['personal_email'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" name="phone"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['phone'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Student ID/Registration Number *</label>
                        <input type="text" class="form-control" name="student_id"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['student_id'] ?? ''); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Password (optional)</label>
                        <input type="password" class="form-control" name="password">
                        <small class="text-muted">Leave blank to use default: ines@2003</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" name="confirm_password">
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="students.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    Next Step <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>

        <?php elseif ($step == 2): ?>
        <!-- Step 2: Academic Info -->
        <h6 class="text-primary mb-3">Step 2: Academic Information</h6>
        <form method="POST">
            <div class="row">
                <?php if ($departmentId === null): ?>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" id="facultySelect" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" 
                                        <?php echo ($_SESSION['student_form']['faculty_id'] ?? '') == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <?php if ($departmentId === null): ?>
                            <select class="form-control" name="department_id" id="departmentSelect" required
                                    data-selected="<?php echo $_SESSION['student_form']['department_id'] ?? ''; ?>">
                                <option value="">Select Department</option>
                            </select>
                        <?php else: ?>
                            <select class="form-control" required disabled>
                                <option value="<?php echo $departmentId; ?>" selected>
                                    <?php echo htmlspecialchars($departmentData['name'] ?? 'Department'); ?>
                                </option>
                            </select>
                            <input type="hidden" name="department_id" value="<?php echo $departmentId; ?>">
                            <small class="text-muted">Locked to your department</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" id="classSelect" required
                                data-selected="<?php echo $_SESSION['student_form']['class_id'] ?? ''; ?>">
                            <option value="">Select Class</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Year of Study *</label>
                        <select class="form-control" name="year_of_study" required>
                            <option value="">Select Year</option>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <option value="<?php echo $i; ?>"
                                        <?php echo ($_SESSION['student_form']['year_of_study'] ?? '') == $i ? 'selected' : ''; ?>>
                                    Year <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Enrollment Date *</label>
                        <input type="date" class="form-control" name="enrollment_date"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['enrollment_date'] ?? date('Y-m-d')); ?>" required>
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

        <?php elseif ($step == 3): ?>
        <!-- Step 3: Attendance Info & Review -->
        <h6 class="text-primary mb-3">Step 3: Attendance Information & Review</h6>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Attendance Method *</label>
                    <select class="form-control" name="attendance_method" id="attendanceMethod">
                        <option value="rfid" <?php echo ($_SESSION['student_form']['attendance_method'] ?? 'rfid') == 'rfid' ? 'selected' : ''; ?>>RFID Card</option>
                        <option value="fingerprint" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                        <option value="qr_code" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'qr_code' ? 'selected' : ''; ?>>QR Code</option>
                        <option value="manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'manual' ? 'selected' : ''; ?>>Manual</option>
                        <option value="rfid.fingerprint" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.fingerprint' ? 'selected' : ''; ?>>RFID + Fingerprint</option>
                        <option value="rfid.qr" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.qr' ? 'selected' : ''; ?>>RFID + QR Code</option>
                        <option value="rfid.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.manual' ? 'selected' : ''; ?>>RFID + Manual</option>
                        <option value="fingerprint.qr" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint.qr' ? 'selected' : ''; ?>>Fingerprint + QR Code</option>
                        <option value="fingerprint.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint.manual' ? 'selected' : ''; ?>>Fingerprint + Manual</option>
                        <option value="qr.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'qr.manual' ? 'selected' : ''; ?>>QR Code + Manual</option>
                        <option value="rfid.fingerprint.qr" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.fingerprint.qr' ? 'selected' : ''; ?>>RFID + Fingerprint + QR Code</option>
                        <option value="rfid.fingerprint.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.fingerprint.manual' ? 'selected' : ''; ?>>RFID + Fingerprint + Manual</option>
                        <option value="rfid.qr.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.qr.manual' ? 'selected' : ''; ?>>RFID + QR Code + Manual</option>
                        <option value="fingerprint.qr.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'fingerprint.qr.manual' ? 'selected' : ''; ?>>Fingerprint + QR Code + Manual</option>
                        <option value="rfid.fingerprint.qr.manual" <?php echo ($_SESSION['student_form']['attendance_method'] ?? '') == 'rfid.fingerprint.qr.manual' ? 'selected' : ''; ?>>RFID + Fingerprint + QR Code + Manual</option>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Assigned Status</label>
                    <select class="form-control" name="assigned_status">
                        <option value="not_assigned" <?php echo ($_SESSION['student_form']['assigned_status'] ?? 'not_assigned') == 'not_assigned' ? 'selected' : ''; ?>>Not Assigned</option>
                        <option value="assigned" <?php echo ($_SESSION['student_form']['assigned_status'] ?? '') == 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="row mb-4" id="rfidField">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">RFID Tag</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="rfid_tag"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['rfid_tag'] ?? ''); ?>"
                               placeholder="Enter RFID tag or scan">
                        <button type="button" class="btn btn-outline-secondary" onclick="scanRFID()">
                            <i class="fas fa-wifi"></i> Scan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4" id="fingerprintField" style="display: none;">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Fingerprint ID</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="fingerprint_id"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['fingerprint_id'] ?? ''); ?>"
                               placeholder="Enter fingerprint ID or scan">
                        <button type="button" class="btn btn-outline-secondary" onclick="scanFingerprint()">
                            <i class="fas fa-fingerprint"></i> Scan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4" id="qrField" style="display: none;">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">QR Code ID</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="qr_code"
                               value="<?php echo htmlspecialchars($_SESSION['student_form']['qr_code'] ?? ''); ?>"
                               placeholder="Enter QR code or scan">
                        <button type="button" class="btn btn-outline-secondary" onclick="scanQRCode()">
                            <i class="fas fa-qrcode"></i> Scan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review Summary -->
        <div class="card bg-light mt-4">
            <div class="card-header">
                <h6 class="mb-0">Review Information</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Name:</strong> <?php echo htmlspecialchars(($_SESSION['student_form']['first_name'] ?? '') . ' ' . ($_SESSION['student_form']['last_name'] ?? '')); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['student_form']['school_email'] ?? ''); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($_SESSION['student_form']['phone'] ?? ''); ?></p>
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($_SESSION['student_form']['student_id'] ?? ''); ?></p>
                    </div>
                    <div class="col-md-6">
                        <?php
                        $reviewDeptName = 'All Departments';
                        if (isset($_SESSION['student_form']['department_id'])) {
                            $reviewDeptId = (int)$_SESSION['student_form']['department_id'];
                            $reviewDept = $db->fetchRow("SELECT name FROM departments WHERE id = ?", [$reviewDeptId]);
                            $reviewDeptName = $reviewDept['name'] ?? 'All Departments';
                        } elseif ($departmentData) {
                            $reviewDeptName = $departmentData['name'];
                        }
                        ?>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($reviewDeptName); ?></p>
                        <p><strong>Year of Study:</strong> Year <?php echo htmlspecialchars($_SESSION['student_form']['year_of_study'] ?? ''); ?></p>
                        <p><strong>Enrollment Date:</strong> <?php echo htmlspecialchars($_SESSION['student_form']['enrollment_date'] ?? ''); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="final_submit" value="1">
            <input type="hidden" name="attendance_method" id="hiddenAttendanceMethod" value="<?php echo htmlspecialchars($_SESSION['student_form']['attendance_method'] ?? 'rfid'); ?>">
            <input type="hidden" name="assigned_status" id="hiddenAssignedStatus" value="<?php echo htmlspecialchars($_SESSION['student_form']['assigned_status'] ?? 'not_assigned'); ?>">
            <input type="hidden" name="rfid_tag" id="hiddenRfidTag" value="<?php echo htmlspecialchars($_SESSION['student_form']['rfid_tag'] ?? ''); ?>">
            <input type="hidden" name="fingerprint_id" id="hiddenFingerprintId" value="<?php echo htmlspecialchars($_SESSION['student_form']['fingerprint_id'] ?? ''); ?>">
            <input type="hidden" name="qr_code" id="hiddenQrCode" value="<?php echo htmlspecialchars($_SESSION['student_form']['qr_code'] ?? ''); ?>">

            <div class="d-flex justify-content-between mt-4">
                <a href="?action=add&step=2" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Previous Step
                </a>
                <div class="d-flex gap-3 align-items-center">
                    <div class="form-group mb-0">
                        <label class="form-label mb-1">Profile Photo (optional)</label>
                        <input type="file" name="avatar" accept="image/*" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Create Student
                    </button>
                </div>
            </div>
        </form>

        <script>
        // Update hidden fields when form fields change
        document.getElementById('attendanceMethod')?.addEventListener('change', function() {
            document.getElementById('hiddenAttendanceMethod').value = this.value;

            // Show/hide relevant fields based on attendance method
            const method = this.value;
            const methods = method.split('.');
            
            document.getElementById('rfidField').style.display = methods.includes('rfid') ? 'block' : 'none';
            document.getElementById('fingerprintField').style.display = methods.includes('fingerprint') ? 'block' : 'none';
            document.getElementById('qrField').style.display = methods.includes('qr_code') ? 'block' : 'none';
        });

        document.querySelector('select[name="assigned_status"]')?.addEventListener('change', function() {
            document.getElementById('hiddenAssignedStatus').value = this.value;
        });

        document.querySelector('input[name="rfid_tag"]')?.addEventListener('input', function() {
            document.getElementById('hiddenRfidTag').value = this.value;
        });

        document.querySelector('input[name="fingerprint_id"]')?.addEventListener('input', function() {
            document.getElementById('hiddenFingerprintId').value = this.value;
        });

        document.querySelector('input[name="qr_code"]')?.addEventListener('input', function() {
            document.getElementById('hiddenQrCode').value = this.value;
        });

        // Initialize field visibility
        const method = document.getElementById('attendanceMethod')?.value || 'rfid';
        const methods = method.split('.');
        document.getElementById('rfidField').style.display = methods.includes('rfid') ? 'block' : 'none';
        document.getElementById('fingerprintField').style.display = methods.includes('fingerprint') ? 'block' : 'none';
        document.getElementById('qrField').style.display = methods.includes('qr_code') ? 'block' : 'none';

        // Scanning functions (placeholder implementations)
        function scanRFID() {
            alert('RFID Scanner: Please scan the RFID card now.\\n\\nThis would integrate with a hardware RFID scanner.');
            // In a real implementation, this would interface with the RFID scanner hardware
            // and automatically populate the RFID tag field
        }

        function scanFingerprint() {
            alert('Fingerprint Scanner: Please place finger on the scanner.\\n\\nThis would integrate with a fingerprint scanner hardware.');
            // In a real implementation, this would interface with the fingerprint scanner
            // and automatically populate the fingerprint ID field
        }

        function scanQRCode() {
            alert('QR Code Scanner: Please scan the QR code.\\n\\nThis would integrate with a QR code scanner or camera.');
            // In a real implementation, this would interface with a QR code scanner
            // and automatically populate the QR code field
        }
        </script>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'edit' && $student): ?>
<!-- Edit Student Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-edit text-primary"></i> Edit Student
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="user_id" value="<?php echo $student['user_id']; ?>">

            <h6 class="text-primary mb-3">Personal Information</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="first_name"
                               value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="last_name"
                               value="<?php echo htmlspecialchars($student['last_name']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">School Email *</label>
                        <input type="email" class="form-control" name="school_email"
                               value="<?php echo htmlspecialchars($student['email']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Personal Email (optional)</label>
                        <input type="email" class="form-control" name="personal_email"
                               value="<?php echo htmlspecialchars($student['personal_email'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" name="phone"
                               value="<?php echo htmlspecialchars($student['phone']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Student ID/Registration Number *</label>
                        <input type="text" class="form-control" name="student_id"
                               value="<?php echo htmlspecialchars($student['registration_number']); ?>" required>
                    </div>
                </div>
            </div>

            <h6 class="text-primary mb-3 mt-4">Academic Information</h6>
            <div class="row">
                <?php if ($departmentId === null): ?>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-control" name="faculty_id" id="facultySelect" required>
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $faculty): ?>
                                <option value="<?php echo $faculty['id']; ?>" 
                                        <?php echo ($student['faculty_id'] ?? '') == $faculty['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($faculty['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <?php
                        $editDeptName = 'Department';
                        if ($student && isset($student['class_id'])) {
                            $editClass = $db->fetchRow("SELECT d.name FROM classes c JOIN departments d ON c.department_id = d.id WHERE c.id = ?", [$student['class_id']]);
                            $editDeptName = $editClass['name'] ?? 'Department';
                        } elseif ($departmentData) {
                            $editDeptName = $departmentData['name'];
                        }
                        ?>
                        <?php if ($departmentId === null): ?>
                            <select class="form-control" name="department_id" id="departmentSelect" required
                                    data-selected="<?php echo $student['department_id'] ?? ''; ?>">
                                <option value="">Select Department</option>
                            </select>
                        <?php else: ?>
                            <select class="form-control" required disabled>
                                <option value="<?php echo $departmentId ?? ''; ?>" selected>
                                    <?php echo htmlspecialchars($editDeptName); ?>
                                </option>
                            </select>
                            <input type="hidden" name="department_id" value="<?php echo $departmentId ?? ''; ?>">
                            <small class="text-muted">Locked to your department</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" id="classSelect" required
                                data-selected="<?php echo $student['class_id'] ?? ''; ?>">
                            <option value="">Select Class</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Year of Study *</label>
                        <select class="form-control" name="year_of_study" required>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <option value="<?php echo $i; ?>"
                                        <?php echo $student['year_of_study'] == $i ? 'selected' : ''; ?>>
                                    Year <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Enrollment Date *</label>
                        <input type="date" class="form-control" name="enrollment_date"
                               value="<?php echo htmlspecialchars($student['admission_date']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-control" name="status" required>
                            <option value="active" <?php echo $student['user_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $student['user_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="suspended" <?php echo $student['user_status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </div>
                </div>
            </div>

            <h6 class="text-primary mb-3 mt-4">Attendance Information</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Attendance Method *</label>
                        <select class="form-control" name="attendance_method" required>
                            <option value="rfid" <?php echo $student['attendance_method'] === 'rfid' ? 'selected' : ''; ?>>RFID Card</option>
                            <option value="fingerprint" <?php echo $student['attendance_method'] === 'fingerprint' ? 'selected' : ''; ?>>Fingerprint</option>
                            <option value="qr_code" <?php echo $student['attendance_method'] === 'qr_code' ? 'selected' : ''; ?>>QR Code</option>
                            <option value="manual" <?php echo $student['attendance_method'] === 'manual' ? 'selected' : ''; ?>>Manual</option>
                            <option value="rfid.fingerprint" <?php echo $student['attendance_method'] === 'rfid.fingerprint' ? 'selected' : ''; ?>>RFID + Fingerprint</option>
                            <option value="rfid.qr" <?php echo $student['attendance_method'] === 'rfid.qr' ? 'selected' : ''; ?>>RFID + QR Code</option>
                            <option value="rfid.manual" <?php echo $student['attendance_method'] === 'rfid.manual' ? 'selected' : ''; ?>>RFID + Manual</option>
                            <option value="fingerprint.qr" <?php echo $student['attendance_method'] === 'fingerprint.qr' ? 'selected' : ''; ?>>Fingerprint + QR Code</option>
                            <option value="fingerprint.manual" <?php echo $student['attendance_method'] === 'fingerprint.manual' ? 'selected' : ''; ?>>Fingerprint + Manual</option>
                            <option value="qr.manual" <?php echo $student['attendance_method'] === 'qr.manual' ? 'selected' : ''; ?>>QR Code + Manual</option>
                            <option value="rfid.fingerprint.qr" <?php echo $student['attendance_method'] === 'rfid.fingerprint.qr' ? 'selected' : ''; ?>>RFID + Fingerprint + QR Code</option>
                            <option value="rfid.fingerprint.manual" <?php echo $student['attendance_method'] === 'rfid.fingerprint.manual' ? 'selected' : ''; ?>>RFID + Fingerprint + Manual</option>
                            <option value="rfid.qr.manual" <?php echo $student['attendance_method'] === 'rfid.qr.manual' ? 'selected' : ''; ?>>RFID + QR Code + Manual</option>
                            <option value="fingerprint.qr.manual" <?php echo $student['attendance_method'] === 'fingerprint.qr.manual' ? 'selected' : ''; ?>>Fingerprint + QR Code + Manual</option>
                            <option value="rfid.fingerprint.qr.manual" <?php echo $student['attendance_method'] === 'rfid.fingerprint.qr.manual' ? 'selected' : ''; ?>>RFID + Fingerprint + QR Code + Manual</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">RFID Tag</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="rfid_tag"
                                   value="<?php echo htmlspecialchars($student['rfid_tag'] ?? ''); ?>"
                                   placeholder="Enter RFID tag or scan">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanRFID()">
                                <i class="fas fa-wifi"></i> Scan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Fingerprint ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="fingerprint_id"
                                   value="<?php echo htmlspecialchars($student['fingerprint_id'] ?? ''); ?>"
                                   placeholder="Enter fingerprint ID or scan">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanFingerprint()">
                                <i class="fas fa-fingerprint"></i> Scan
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">QR Code ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="qr_code"
                                   value="<?php echo htmlspecialchars($student['qr_code'] ?? ''); ?>"
                                   placeholder="Enter QR code or scan">
                            <button type="button" class="btn btn-outline-secondary" onclick="scanQRCode()">
                                <i class="fas fa-qrcode"></i> Scan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Profile Photo (optional)</label>
                        <input type="file" name="avatar" accept="image/*" class="form-control">
                        <?php if (!empty($student['avatar'])): ?>
                            <small class="text-muted">Current: <?php echo basename($student['avatar']); ?></small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="students.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Student
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<style>
.step-indicator {
    display: flex;
    gap: 0.5rem;
}

.step-indicator .step {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: #6c757d;
}

.step-indicator .step.active {
    background: #28a745;
    color: white;
}
</style>

<script>
// Scanning functions (placeholder implementations)
function scanRFID() {
    alert('RFID Scanner: Please scan the RFID card now.\n\nThis would integrate with a hardware RFID scanner.');
    // In a real implementation, this would interface with the RFID scanner hardware
    // and automatically populate the RFID tag field
}

function scanFingerprint() {
    alert('Fingerprint Scanner: Please place finger on the scanner.\n\nThis would integrate with a fingerprint scanner hardware.');
    // In a real implementation, this would interface with the fingerprint scanner
    // and automatically populate the fingerprint ID field
}

function scanQRCode() {
    alert('QR Code Scanner: Please scan the QR code.\n\nThis would integrate with a QR code scanner or camera.');
    // In a real implementation, this would interface with a QR code scanner
    // and automatically populate the QR code field
}

// Auto-hide toast notification after 10 seconds
const toast = document.getElementById('toastNotification');
if (toast) {
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }, 10000);
}
</script>

<?php
$inlineJS = "
// Pre-loaded data for cascading selects
let allDepartments, allClasses, studentsData;
if (typeof allDepartments === 'undefined') {
    allDepartments = " . $departmentsJson . ";
    allClasses = " . $classesJson . ";
    studentsData = " . $studentsJson . ";
}

const studentsById = {};
if (Array.isArray(studentsData)) {
    studentsData.forEach(student => {
        studentsById[student.id] = student;
    });
}

// Cascade dropdowns - Load departments when faculty changes
const facultySelect = document.getElementById('facultySelect');
const departmentSelect = document.getElementById('departmentSelect');
const classSelect = document.getElementById('classSelect');

if (facultySelect && departmentSelect) {
    facultySelect.addEventListener('change', function() {
        const facultyId = this.value;
        
        // Clear and reset department and class
        departmentSelect.innerHTML = '<option value=\"\">Select Department</option>';
        if (classSelect) {
            classSelect.innerHTML = '<option value=\"\">Select Class</option>';
        }
        
        if (facultyId) {
            // Filter and add departments for selected faculty
            const filteredDepts = allDepartments.filter(dept => dept.faculty_id == facultyId);
            filteredDepts.forEach(dept => {
                const option = document.createElement('option');
                option.value = dept.id;
                option.textContent = dept.name;
                departmentSelect.appendChild(option);
            });
        }
    });
}

if (departmentSelect && classSelect) {
    departmentSelect.addEventListener('change', function() {
        const departmentId = this.value;
        
        // Clear and reset class
        classSelect.innerHTML = '<option value=\"\">Select Class</option>';
        
        if (departmentId) {
            // Filter and add classes for selected department
            const filteredClasses = allClasses.filter(cls => cls.department_id == departmentId);
            filteredClasses.forEach(cls => {
                const option = document.createElement('option');
                option.value = cls.id;
                option.textContent = cls.name;
                classSelect.appendChild(option);
            });
        }
    });
}

// Initialize on page load if values are already selected
document.addEventListener('DOMContentLoaded', function() {
    // Existing cascading selects for the add/edit form
    if (facultySelect && facultySelect.value && departmentSelect) {
        facultySelect.dispatchEvent(new Event('change'));
        
        // Wait a bit then restore department selection
        setTimeout(() => {
            const savedDeptId = departmentSelect.getAttribute('data-selected');
            if (savedDeptId) {
                departmentSelect.value = savedDeptId;
                departmentSelect.dispatchEvent(new Event('change'));
                
                // Wait a bit then restore class selection
                setTimeout(() => {
                    const savedClassId = classSelect?.getAttribute('data-selected');
                    if (savedClassId && classSelect) {
                        classSelect.value = savedClassId;
                    }
                }, 100);
            }
        }, 100);
    }

    // Header filters: reload classes when department changes
    const headerDeptFilter = document.getElementById('filterDepartment');
    const headerClassFilter = document.getElementById('filterClass');

    if (headerDeptFilter && headerClassFilter && Array.isArray(allClasses)) {
        headerDeptFilter.addEventListener('change', function() {
            const deptId = this.value;
            const previousClass = headerClassFilter.value;

            // Reset class options
            headerClassFilter.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = 'All Classes';
            headerClassFilter.appendChild(defaultOpt);

            // If a department is selected, add its classes only
            if (deptId) {
                const filteredClasses = allClasses.filter(c => String(c.department_id) === String(deptId));
                filteredClasses.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.name;
                    headerClassFilter.appendChild(opt);
                });
            } else {
                // No department filter: show all classes
                allClasses.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.name;
                    headerClassFilter.appendChild(opt);
                });
            }

            // If previous class does not belong to current dept, clear it
            if (deptId) {
                const stillValid = Array.from(headerClassFilter.options).some(o => o.value === previousClass);
                headerClassFilter.value = stillValid ? previousClass : '';
            } else {
                headerClassFilter.value = previousClass;
            }

            // Trigger change so pagination + filters recompute
            headerClassFilter.dispatchEvent(new Event('change'));
        });
    }
});

function deleteStudent(studentId, userId) {
    if (!confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
        return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'students.php?action=delete';

    const inputStudent = document.createElement('input');
    inputStudent.type = 'hidden';
    inputStudent.name = 'student_id';
    inputStudent.value = studentId;

    const inputUser = document.createElement('input');
    inputUser.type = 'hidden';
    inputUser.name = 'user_id';
    inputUser.value = userId;

    form.appendChild(inputStudent);
    form.appendChild(inputUser);
    document.body.appendChild(form);
    form.submit();
}

window.viewStudent = function(studentId) {
    const student = studentsById[studentId];
    if (!student) {
        console.warn('Student not found for modal', studentId);
        return;
    }

    const modalEl = document.getElementById('viewStudentModal');
    if (!modalEl) {
        return;
    }

    const setText = (elementId, value, fallback = 'N/A') => {
        const el = document.getElementById(elementId);
        if (el) {
            el.textContent = value ? value : fallback;
        }
    };

    const fullName = [student.first_name, student.last_name].filter(Boolean).join(' ');
    setText('modalStudentName', fullName || 'N/A');

    // Set avatar image in modal
    const avatarImg = document.getElementById('modalStudentAvatar');
    if (avatarImg) {
        if (student.avatar && student.avatar.trim() !== '') {
            // Avatar path is already relative from root (e.g., 'uploads/profiles/filename.jpg')
            // From staff/registration/ we need to go up two levels to reach root
            let avatarPath = student.avatar;
            // Ensure path doesn't already start with ../
            if (!avatarPath.startsWith('../') && !avatarPath.startsWith('http')) {
                avatarPath = '../../' + avatarPath;
            }
            avatarImg.src = avatarPath;
            // Fallback if image fails to load
            avatarImg.onerror = function() {
                console.warn('Failed to load avatar:', avatarPath);
                this.onerror = null; // Prevent infinite loop
                this.src = '../../assets/img/default-avatar.svg';
            };
        } else {
            avatarImg.src = '../../assets/img/default-avatar.svg';
        }
    }
    setText('modalStudentId', student.student_id);
    setText('modalStudentEmail', student.email);
    setText('modalStudentPersonalEmail', student.personal_email ?? '');
    setText('modalStudentPhone', student.phone);

    const statusBadge = document.getElementById('modalStudentStatus');
    if (statusBadge) {
        statusBadge.textContent = (student.user_status || 'N/A').charAt(0).toUpperCase() + (student.user_status || 'N/A').slice(1);
        statusBadge.className = 'badge ' + (student.user_status === 'active' ? 'badge-success' : 'badge-warning');
    }

    setText('modalStudentFaculty', student.faculty_name);
    setText('modalStudentDepartment', student.department_name);
    setText('modalStudentClass', student.class_name);
    setText('modalStudentYear', student.year_of_study ? 'Year ' + student.year_of_study : '');
    setText('modalStudentAttendance', student.attendance_method ? student.attendance_method.toUpperCase() : '');
    setText('modalStudentEnrollment', student.admission_date);

    setText('modalStudentRFID', student.rfid_tag, 'Not set');
    setText('modalStudentFingerprint', student.fingerprint_id, 'Not set');
    setText('modalStudentQR', student.qr_code, 'Not set');

    const formatDateTime = (value) => {
        if (!value) {
            return 'Never';
        }
        return value;
    };

    setText('modalStudentLastLogin', formatDateTime(student.last_login));
    setText('modalStudentCreatedAt', student.created_at);
    setText('modalStudentUpdatedAt', student.updated_at);

    const editLink = document.getElementById('modalEditLink');
    if (editLink) {
        editLink.href = `?action=edit&id=\${student.id}`;
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        // Fallback: toggle modal via data attributes if Bootstrap JS missing
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.removeAttribute('aria-hidden');
    }
}

// Department + class filter for students table (pagination and search removed)
document.addEventListener('DOMContentLoaded', function() {
    const table = document.getElementById('studentsTable');
    const departmentFilter = document.getElementById('filterDepartment');
    const classFilter = document.getElementById('filterClass');

    if (!table) {
        return;
    }

    const tbody = table.querySelector('tbody');
    if (!tbody) return;
    const allRows = Array.from(tbody.querySelectorAll('tr'));
    if (!allRows.length) return;

    let currentDepartment = '';
    let currentClass = '';

    function getFilteredRows() {
        return allRows.filter(row => {
            const rowDept = row.dataset.department || '';
            const matchesDept = !currentDepartment || rowDept === currentDepartment;

            const rowClass = row.dataset.class || '';
            const matchesClass = !currentClass || rowClass === currentClass;

            return matchesDept && matchesClass;
        });
    }

    function renderTable() {
        const filtered = getFilteredRows();

        // Hide all rows first
        allRows.forEach(row => { row.style.display = 'none'; });

        // Show filtered rows
        filtered.forEach(row => {
            row.style.display = '';
        });
    }

    if (departmentFilter) {
        departmentFilter.addEventListener('change', function() {
            currentDepartment = this.value || '';
            renderTable();
        });
    }

    if (classFilter) {
        classFilter.addEventListener('change', function() {
            currentClass = this.value || '';
            renderTable();
        });
    }

    // Initial render - show all rows
    renderTable();
});

// CSV Import Preview
document.addEventListener('DOMContentLoaded', function() {
    const importFileInput = document.getElementById('importFile');
    const importPreview = document.getElementById('importPreview');
    const previewTable = document.getElementById('previewTable');
    const importErrors = document.getElementById('importErrors');
    const importForm = document.getElementById('importForm');

    if (importFileInput && importPreview && previewTable) {
        importFileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) {
                importPreview.classList.add('d-none');
                return;
            }

            // Validate file type
            if (!file.name.toLowerCase().endsWith('.csv')) {
                importErrors.textContent = 'Please select a CSV file.';
                importErrors.classList.remove('d-none');
                importPreview.classList.add('d-none');
                return;
            }

            importErrors.classList.add('d-none');

            // Read file
            const reader = new FileReader();
            reader.onload = function(event) {
                try {
                    const text = event.target.result;
                    const newlineRegex = new RegExp('\\r?\\n');
                    const lines = text.split(newlineRegex).filter(line => line.trim());
                    
                    if (lines.length < 2) {
                        throw new Error('CSV file must have at least a header row and one data row.');
                    }

                    // Parse CSV (simple parser - handles basic cases)
                    const parseCSVLine = function(line) {
                        const result = [];
                        let current = '';
                        let inQuotes = false;
                        const quoteChar = String.fromCharCode(34);
                        
                        for (let i = 0; i < line.length; i++) {
                            const char = line[i];
                            
                            if (char === quoteChar) {
                                inQuotes = !inQuotes;
                            } else if (char === ',' && !inQuotes) {
                                result.push(current.trim());
                                current = '';
                            } else {
                                current += char;
                            }
                        }
                        result.push(current.trim());
                        return result;
                    };

                    const headers = parseCSVLine(lines[0]);
                    const dataRows = lines.slice(1, Math.min(6, lines.length)); // First 5 data rows

                    // Build preview table
                    let thead = previewTable.querySelector('thead');
                    let tbody = previewTable.querySelector('tbody');
                    
                    thead.innerHTML = '';
                    tbody.innerHTML = '';

                    // Header row
                    const headerRow = document.createElement('tr');
                    headers.forEach(header => {
                        const th = document.createElement('th');
                        th.textContent = header;
                        headerRow.appendChild(th);
                    });
                    thead.appendChild(headerRow);

                    // Data rows
                    dataRows.forEach((line, idx) => {
                        const row = parseCSVLine(line);
                        const tr = document.createElement('tr');
                        headers.forEach((header, colIdx) => {
                            const td = document.createElement('td');
                            td.textContent = row[colIdx] || '';
                            tr.appendChild(td);
                        });
                        tbody.appendChild(tr);
                    });

                    importPreview.classList.remove('d-none');
                } catch (error) {
                    importErrors.textContent = 'Error reading file: ' + error.message;
                    importErrors.classList.remove('d-none');
                    importPreview.classList.add('d-none');
                }
            };

            reader.onerror = function() {
                importErrors.textContent = 'Error reading file. Please try again.';
                importErrors.classList.remove('d-none');
                importPreview.classList.add('d-none');
            };

            reader.readAsText(file);
        });
    }
});
";

// Add import errors handling separately
if (isset($_SESSION['import_errors']) && !empty($_SESSION['import_errors'])) {
    $inlineJS .= "
    // Show import errors from session
    document.addEventListener('DOMContentLoaded', function() {
        const errorAlert = document.getElementById('importErrors');
        if (errorAlert) {
            const errors = " . json_encode($_SESSION['import_errors']) . ";
            errorAlert.innerHTML = '<strong>Import Errors:</strong><ul class=\"mb-0\"><li>' + errors.slice(0, 10).join('</li><li>') + '</li></ul>';
            errorAlert.classList.remove('d-none');
            
            // Show modal if not already shown
            const importModal = document.getElementById('importModal');
            if (importModal && typeof bootstrap !== 'undefined') {
                const modal = new bootstrap.Modal(importModal);
                modal.show();
            }
        }
    });
    ";
    unset($_SESSION['import_errors']);
}

if (isset($inlineJS)) {
    echo '<script>' . $inlineJS . '</script>';
}
?>

<?php require_once '../includes/footer.php'; ?>

