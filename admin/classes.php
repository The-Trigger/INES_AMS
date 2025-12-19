<?php

define('ADMIN_ACCESS', true);
$pageTitle = 'Class Management';
$pageSubtitle = 'Manage academic classes';

// Initialize before header to allow redirects
require_once '../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize database and variables
$db = new Database();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$step = $_GET['step'] ?? 1;
$classId = $_POST['id'] ?? $_GET['id'] ?? null;
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process form submissions
    try {
        if ($action === 'delete' && $classId) {
            // Check if the class has students
            $studentCount = $db->count('students', 'class_id = :class_id', [':class_id' => $classId]);
            if ($studentCount > 0) {
                throw new Exception('Cannot delete class because it has students assigned to it.');
            }
            
            if ($db->delete('classes', 'id = :id', [':id' => $classId])) {
                $_SESSION['toast_message'] = 'Class deleted successfully';
                $_SESSION['toast_type'] = 'success';
                header('Location: classes.php');
                exit;
            }
        } elseif ($action === 'edit' && $classId) {
            $data = [
                'name' => sanitize($_POST['name'] ?? ''),
                'code' => strtoupper(sanitize($_POST['code'] ?? '')),
                'student_count' => (int)($_POST['student_count'] ?? 0),
                'description' => sanitize($_POST['description'] ?? ''),
                'faculty_id' => (int)($_POST['faculty_id'] ?? 0),
                'department_id' => !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null,
                'semester' => sanitize($_POST['semester'] ?? ''),
                'academic_year' => sanitize($_POST['academic_year'] ?? ''),
                'program' => sanitize($_POST['program'] ?? ''),
                'time_slot' => sanitize($_POST['time_slot'] ?? ''),
                'status' => sanitize($_POST['status'] ?? 'active'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->update('classes', $data, 'id = :id', [':id' => $classId])) {
                $_SESSION['toast_message'] = 'Class updated successfully';
                $_SESSION['toast_type'] = 'success';
                $redirectToList = true;
            }
        } elseif ($action === 'add' && isset($_POST['final_submit'])) {
            if (!isset($_SESSION['class_form'])) {
                $message = 'Session expired. Please start the class creation process again.';
                $messageType = 'error';
            } else {
                $data = [
                    'name' => sanitize($_SESSION['class_form']['name'] ?? ''),
                    'code' => strtoupper(sanitize($_SESSION['class_form']['code'] ?? '')),
                    'student_count' => (int)($_SESSION['class_form']['student_count'] ?? 0),
                    'description' => sanitize($_SESSION['class_form']['description'] ?? ''),
                    'faculty_id' => (int)($_SESSION['class_form']['faculty_id'] ?? 0),
                    'department_id' => !empty($_SESSION['class_form']['department_id']) ? (int)$_SESSION['class_form']['department_id'] : null,
                    'semester' => sanitize($_SESSION['class_form']['semester'] ?? ''),
                    'academic_year' => sanitize($_SESSION['class_form']['academic_year'] ?? ''),
                    'program' => sanitize($_SESSION['class_form']['program'] ?? ''),
                    'time_slot' => sanitize($_SESSION['class_form']['time_slot'] ?? ''),
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                if ($db->insert('classes', $data)) {
                    unset($_SESSION['class_form']);
                    $_SESSION['toast_message'] = 'Class created successfully';
                    $_SESSION['toast_type'] = 'success';
                    $redirectToList = true;
                } else {
                    $message = 'Failed to create class. Please check your data and try again.';
                    $messageType = 'error';
                }
            }
        } else {
            // Store form data in session
            if (!isset($_SESSION['class_form'])) {
                $_SESSION['class_form'] = [];
            }
            
            foreach ($_POST as $key => $value) {
                $_SESSION['class_form'][$key] = $value;
            }
            
            if ($step < 3) {
                $step++;
                header('Location: classes.php?action=add&step=' . $step);
                exit;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$classes = [];
$stats = [];
$faculties = [];
$departments = [];

try {
    $faculties = $db->fetchAll("SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    
    if ($action === 'list') {
        $classes = $db->fetchAll("
            SELECT c.*, f.name as faculty_name, d.name as department_name,
                   COUNT(DISTINCT s.id) as student_count_actual
            FROM classes c
            LEFT JOIN faculties f ON c.faculty_id = f.id
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN students s ON c.id = s.class_id
            GROUP BY c.id
            ORDER BY f.name, d.name, c.name
        ");
    
        $stats = [
            'total' => $db->count('classes'),
            'active' => $db->count('classes', 'status = :status', [':status' => 'active']),
            'inactive' => $db->count('classes', 'status = :status', [':status' => 'inactive']),
            'students' => $db->count('students')
        ];
    }
} catch (Exception $e) {
    $message = 'Error: ' . $e->getMessage();
    $messageType = 'error';
    $classes = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'students' => 0];
}

// Get all departments for the form (used in step 2)
try {
    $departments = $db->fetchAll("SELECT id, name, faculty_id FROM departments WHERE status = 'active' ORDER BY name");
} catch (Exception $e) {
    $departments = [];
}

// Convert departments to JSON for JavaScript
$departmentsJson = json_encode($departments);

// Get toast message from session
$toastMessage = $_SESSION['toast_message'] ?? '';
$toastType = $_SESSION['toast_type'] ?? '';
unset($_SESSION['toast_message'], $_SESSION['toast_type']);

// NOW include header after all redirects are done
require_once 'includes/header.php';
?>

<?php if ($toastMessage): ?>
<div id="toastNotification" class="toast-notification <?php echo $toastType; ?>">
    <i class="fas fa-<?php echo $toastType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
    <span><?php echo htmlspecialchars($toastMessage); ?></span>
</div>
<?php endif; ?>


<?php 
if ($action === 'list') {
    require_once 'views/classes/list.php';
} else if ($action === 'add') {
    require_once 'views/classes/add.php';
} else if ($action === 'edit' && $classId) {
    // Get class details for edit form
    $class = $db->fetchRow("SELECT * FROM classes WHERE id = :id", [':id' => $classId]);
    if (!$class) {
        header('Location: classes.php');
        exit;
    }
    require_once 'views/classes/edit.php';
}

// Include delete confirmation modal
require_once 'includes/delete-modal.php';
?>

<style>
.step-indicator {
    display: flex;
    gap: 10px;
}

.step {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: #6c757d;
}

.step.active {
    background: var(--primary-green);
    color: white;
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

/* Responsive adjustments */
@media (max-width: 768px) {
    .card-header .d-flex {
        flex-direction: column;
        align-items: flex-start !important;
    }
    
    .step-indicator {
        margin-top: 10px;
    }
    
    .table-responsive {
        font-size: 0.85rem;
    }
    
    .btn-group {
        flex-direction: column;
    }
}
</style>

<script>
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
$departmentsJson = json_encode($departments);
$currentTimeSlotJs = json_encode(isset($class) ? ($class['time_slot'] ?? '') : '');

$inlineJS = "
// Pre-loaded departments from PHP
const allDepartments = " . $departmentsJson . ";

// Cache DOM elements
const searchInput = document.getElementById('searchInput');
const departmentSelect = document.getElementById('departmentSelect');
const timeSlotSelect = document.getElementById('timeSlotSelect');

// Current values for edit mode
const currentTimeSlot = " . $currentTimeSlotJs . ";

// Initialize after DOM load
document.addEventListener('DOMContentLoaded', function() {
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#classesTable tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }

    // Load departments if faculty is already selected (for add step 2 or edit page)
    if (departmentSelect) {
        const facultySelect = document.querySelector('select[name=\"faculty_id\"]');
        if (facultySelect) {
            // Load departments on page load if faculty is selected
            if (facultySelect.value) {
                const selectedDept = " . (($action === 'edit' && isset($class['department_id'])) ? $class['department_id'] : (isset($_SESSION['class_form']['department_id']) ? $_SESSION['class_form']['department_id'] : 'null')) . ";
                console.log('Initial faculty value:', facultySelect.value, 'Selected dept:', selectedDept);
                loadDepartments(facultySelect.value, selectedDept);
            }
            
            // Add event listener for faculty change
            facultySelect.addEventListener('change', function() {
                console.log('Faculty changed to:', this.value);
                if (this.value) {
                    loadDepartments(this.value);
                } else {
                    departmentSelect.innerHTML = '<option value=\"\">Select Department</option>';
                }
            });
        }
    }
    
    // Initialize time slots if program is selected
    const programSelect = document.querySelector('select[name=\"program\"]');
    if (programSelect && timeSlotSelect) {
        if (programSelect.value) {
            toggleTimeSlot(programSelect.value);
            // Set current time slot after options are loaded
            setTimeout(() => {
                if (currentTimeSlot) timeSlotSelect.value = currentTimeSlot;
            }, 10);
        }
        
        programSelect.addEventListener('change', function() {
            toggleTimeSlot(this.value);
            // Set current time slot if it matches one of the options
            if (currentTimeSlot) {
                setTimeout(() => timeSlotSelect.value = currentTimeSlot, 10);
            }
        });
    }
});

function loadDepartments(facultyId, selectedDeptId = null) {
    if (!facultyId || !departmentSelect) return;
    
    console.log('Loading departments for faculty:', facultyId);
    
    // Use pre-loaded departments (faster and more reliable)
    const filteredDepartments = allDepartments.filter(dept => dept.faculty_id == facultyId);
    
    // Clear existing options
    departmentSelect.innerHTML = '';
    
    // Add default option
    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = 'Select Department';
    departmentSelect.appendChild(defaultOption);
    
    // Add department options
    if (filteredDepartments && filteredDepartments.length > 0) {
        filteredDepartments.forEach(dept => {
            const option = document.createElement('option');
            option.value = dept.id;
            option.textContent = dept.name;
            if (selectedDeptId && dept.id == selectedDeptId) {
                option.selected = true;
            }
            departmentSelect.appendChild(option);
        });
        console.log('Loaded', filteredDepartments.length, 'departments for faculty', facultyId);
    } else {
        console.log('No departments found for faculty', facultyId);
        const noDeptOption = document.createElement('option');
        noDeptOption.value = '';
        noDeptOption.textContent = 'No departments available';
        noDeptOption.disabled = true;
        departmentSelect.appendChild(noDeptOption);
    }
}

function addTimeSlotOption(text, value) {
    if (!timeSlotSelect) return;
    const option = document.createElement('option');
    option.value = value;
    option.textContent = text;
    if (value === currentTimeSlot) {
        option.selected = true;
    }
    timeSlotSelect.appendChild(option);
}

function toggleTimeSlot(program) {
    if (!timeSlotSelect) return;
    
    // Clear existing options
    while (timeSlotSelect.firstChild) {
        timeSlotSelect.removeChild(timeSlotSelect.firstChild);
    }
    
    // Add default option
    addTimeSlotOption('Select Time Slot', '');
    
    if (program === 'day') {
        addTimeSlotOption('8:00 - 13:00', '8:00-13:00');
        addTimeSlotOption('12:00 - 17:00', '12:00-17:00');
    } else if (program === 'evening') {
        addTimeSlotOption('17:30 - 22:00', '17:30-22:00');
    } else if (program === 'weekend') {
        addTimeSlotOption('8:00 - 12:00', '8:00-12:00');
        addTimeSlotOption('14:00 - 18:00', '14:00-18:00');
    }
}

function confirmDelete(id) {
    if (!id) return;
    const modal = document.getElementById('deleteConfirmModal');
    if (!modal) return;
    
    document.getElementById('deleteItemId').value = id;
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}
";

require_once 'includes/footer.php';
?>