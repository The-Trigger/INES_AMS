<?php
$pageTitle = 'Fee Structure Management';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Fee Structure', 'url' => 'fee_structure.php']
];

// Initialize database and security
require_once '../../config/config.php';
require_once '../../config/functions.php';
validateStaffAccess();
$security = new StaffSecurity();

// Check user authentication
$currentUser = $security->getCurrentUser();
if (!$currentUser) {
    header('Location: ../../login.php');
    exit;
}

$db = $security->getDatabase();
$action = $_POST['action'] ?? '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_fee_structure':
                // Add new fee structure
                try {
                    $feeType = sanitize($_POST['fee_type']);
                    $actualFeeType = $feeType;
                    
                    // If fee type is 'other', use the custom fee type from textarea
                    if ($feeType === 'other' && !empty($_POST['other_fee_type'])) {
                        $actualFeeType = sanitize($_POST['other_fee_type']);
                    }
                    
                    $feeData = [
                        'department_id' => !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null,
                        'fee_name' => sanitize($_POST['fee_name']),
                        'fee_type' => $actualFeeType,
                        'amount' => (float)$_POST['amount'],
                        'payment_frequency' => sanitize($_POST['payment_frequency']),
                        'academic_year' => sanitize($_POST['academic_year']),
                        'semester' => (int)$_POST['semester'],
                        'status' => 'active',
                        'created_at' => date('Y-m-d H:i:s'),
                        'created_by' => $currentUser['id']
                    ];
                    
                    $feeId = $db->insert('fee_structures', $feeData);
                    if ($feeId) {
                        $_SESSION['toast_message'] = 'Fee structure added successfully';
                        $_SESSION['toast_type'] = 'success';
                        echo 'Fee structure added successfully';
                    } else {
                        echo 'Error: Failed to add fee structure';
                    }
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error adding fee structure: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                    echo 'Error: ' . $e->getMessage();
                }
                break;
                
            case 'edit_fee_structure':
                // Edit fee structure
                try {
                    $feeId = (int)$_POST['fee_id'];
                    $feeData = [
                        'fee_name' => sanitize($_POST['fee_name']),
                        'fee_type' => sanitize($_POST['fee_type']),
                        'amount' => (float)$_POST['amount'],
                        'payment_frequency' => sanitize($_POST['payment_frequency']),
                        'academic_year' => sanitize($_POST['academic_year']),
                        'semester' => (int)$_POST['semester'],
                        'status' => sanitize($_POST['status']),
                        'updated_at' => date('Y-m-d H:i:s'),
                        'updated_by' => $currentUser['id']
                    ];
                    
                    if ($db->update('fee_structures', $feeData, 'id = ?', [$feeId])) {
                        $_SESSION['toast_message'] = 'Fee structure updated successfully';
                        $_SESSION['toast_type'] = 'success';
                        echo 'Fee structure updated successfully';
                    } else {
                        echo 'Error: Failed to update fee structure';
                    }
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error updating fee structure: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                    echo 'Error: ' . $e->getMessage();
                }
                break;
                
            case 'delete_fee_structure':
                // Delete fee structure
                try {
                    $feeId = (int)$_POST['fee_id'];
                    
                    // Check if fee structure exists
                    $existingFee = $db->fetchRow("SELECT id FROM fee_structures WHERE id = ?", [$feeId]);
                    if (!$existingFee) {
                        echo 'Error: Fee structure not found';
                        exit;
                    }
                    
                    if ($db->delete('fee_structures', 'id = ?', [$feeId])) {
                        $_SESSION['toast_message'] = 'Fee structure deleted successfully';
                        $_SESSION['toast_type'] = 'success';
                        echo 'Fee structure deleted successfully';
                    } else {
                        echo 'Error: Failed to delete fee structure';
                    }
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error deleting fee structure: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                    echo 'Error: ' . $e->getMessage();
                }
                break;
                
            case 'mark_fee_paid':
                // Mark student fee as paid
                try {
                    $studentFeeId = (int)$_POST['student_fee_id'];
                    $paymentData = [
                        'status' => 'paid',
                        'payment_date' => date('Y-m-d H:i:s'),
                        'payment_method' => sanitize($_POST['payment_method']),
                        'reference_number' => sanitize($_POST['reference_number'] ?? ''),
                        'notes' => sanitize($_POST['notes'] ?? ''),
                        'updated_at' => date('Y-m-d H:i:s')
                    ];
                    
                    if ($db->update('student_fees', $paymentData, 'id = ?', [$studentFeeId])) {
                        $_SESSION['toast_message'] = 'Fee marked as paid successfully';
                        $_SESSION['toast_type'] = 'success';
                        echo 'Fee marked as paid successfully';
                    } else {
                        echo 'Error: Failed to update fee status';
                    }
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error marking fee as paid: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                    echo 'Error: ' . $e->getMessage();
                }
                break;
        }
        
        header('Location: fee_structure.php');
        exit;
    }
}

// Fetch data for display
try {
    // Get departments for dropdown
    $departments = $db->fetchAll("SELECT id, name, code FROM departments ORDER BY name");
    
    // Get fee structures - simplified query
    $feeStructures = $db->fetchAll("
        SELECT fs.*, d.name as department_name 
        FROM fee_structures fs 
        LEFT JOIN departments d ON fs.department_id = d.id 
        ORDER BY COALESCE(d.name, 'General'), fs.fee_name
    ");
    
    // Get student fees - corrected query using proper table structure
    try {
        $studentFees = $db->fetchAll("
            SELECT sf.*, s.registration_number, u.first_name, u.last_name, 
                   fs.fee_name, fs.amount, fs.fee_type, d.name as department_name, c.name as class_name
            FROM student_fees sf
            JOIN students s ON sf.student_id = s.id
            JOIN users u ON s.user_id = u.id
            JOIN fee_structures fs ON sf.fee_type_id = fs.id
            LEFT JOIN classes c ON s.class_id = c.id
            LEFT JOIN departments d ON c.department_id = d.id
            ORDER BY sf.due_date DESC
        ");
        
        // Debug: Log the results
        error_log("Student fees query returned: " . count($studentFees) . " records");
        if (empty($studentFees)) {
            error_log("No student fees found. Checking if tables exist...");
            
            // Check if student_fees table exists
            $tableCheck = $db->fetchRow("SHOW TABLES LIKE 'student_fees'");
            if (!$tableCheck) {
                error_log("student_fees table does not exist");
            } else {
                // Check if there are any fee structures
                $feeCount = $db->fetchRow("SELECT COUNT(*) as count FROM fee_structures");
                error_log("fee_structures count: " . $feeCount['count']);
                
                // Check if there are any students
                $studentCount = $db->fetchRow("SELECT COUNT(*) as count FROM students");
                error_log("students count: " . $studentCount['count']);
                
                // Check student_fees count
                $studentFeeCount = $db->fetchRow("SELECT COUNT(*) as count FROM student_fees");
                error_log("student_fees count: " . $studentFeeCount['count']);
            }
        }
        
    } catch (Exception $studentFeeError) {
        // If student fees query fails, set empty array and log error
        error_log("Student fees query error: " . $studentFeeError->getMessage());
        $studentFees = [];
    }
    
} catch (Exception $e) {
    error_log("Error fetching fee data: " . $e->getMessage());
    $departments = [];
    $feeStructures = [];
    $studentFees = [];
}

// Determine active tab from URL parameter
$activeTab = $_GET['tab'] ?? 'student-fees';
$validTabs = ['student-fees', 'fee-structures'];
if (!in_array($activeTab, $validTabs)) {
    $activeTab = 'student-fees';
}

require_once '../includes/header.php';
?>

<!-- Toast Container -->
<div id="toast-container" class="toast-container"></div>

<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-list-alt"></i> Fee Structure Management</h3>
    </div>
    <div class="card-content">
        
        <!-- Tabs Navigation -->
        <ul class="nav nav-tabs" id="feeTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link <?php echo $activeTab === 'student-fees' ? 'active' : ''; ?>"
                   href="?tab=student-fees" role="tab">
                    <i class="fas fa-user-graduate"></i> Student Fees
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?php echo $activeTab === 'fee-structures' ? 'active' : ''; ?>"
                   href="?tab=fee-structures" role="tab">
                    <i class="fas fa-list-alt"></i> Fee Structures
                </a>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="feeTabsContent">
            
            <!-- Student Fees Tab -->
            <div class="tab-pane <?php echo $activeTab === 'student-fees' ? 'show active' : ''; ?>" id="student-fees" role="tabpanel">
                <div class="d-flex justify-content-between mb-3">
                    <h5>Student Fee Management</h5>
                    <div class="btn-group">
                        <button class="btn btn-primary" onclick="exportStudentFees()">
                            <i class="fas fa-download"></i> Export
                        </button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Registration No</th>
                                <th>Department</th>
                                <th>Class</th>
                                <th>Fee Name</th>
                                <th>Amount</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Payment Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($studentFees)): ?>
                                <?php foreach ($studentFees as $fee): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($fee['first_name'] . ' ' . $fee['last_name']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($fee['registration_number']); ?></td>
                                        <td><?php echo htmlspecialchars($fee['department_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($fee['class_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($fee['fee_name']); ?></td>
                                        <td><?php echo number_format($fee['amount'], 2); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($fee['due_date'])); ?></td>
                                        <td>
                                            <?php
                                            $status = $fee['status'] ?? 'unpaid';
                                            $badgeClass = match($status) {
                                                'paid' => 'success',
                                                'unpaid' => 'warning',
                                                'partial' => 'info',
                                                default => 'secondary'
                                            };
                                            ?>
                                            <span class="badge bg-<?php echo $badgeClass; ?>">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $fee['created_at'] ? date('M d, Y', strtotime($fee['created_at'])) : '-'; ?>
                                        </td>
                                        <td>
                                            <?php if ($fee['status'] !== 'paid'): ?>
                                                <button class="btn btn-sm btn-success" onclick="markAsPaid(<?php echo $fee['id']; ?>)">
                                                    <i class="fas fa-check"></i> Mark Paid
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-info" onclick="viewPaymentDetails(<?php echo $fee['id']; ?>)">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center">No student fees found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Fee Structures Tab -->
            <div class="tab-pane <?php echo $activeTab === 'fee-structures' ? 'show active' : ''; ?>" id="fee-structures" role="tabpanel">
                <div class="d-flex justify-content-between mb-3">
                    <h5>Fee Structure Management</h5>
                    <button class="btn btn-primary" onclick="openAddFeeModal()">
                        <i class="fas fa-plus"></i> Add Fee Structure
                    </button>
                </div>
                
                <!-- Registration Fees Section -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="fas fa-user-plus"></i> Registration & Other Fees</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Fee Name</th>
                                        <th>Fee Type</th>
                                        <th>Amount</th>
                                        <th>Payment Frequency</th>
                                        <th>Academic Year</th>
                                        <th>Semester</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $registrationFees = array_filter($feeStructures, function($fee) {
                                        return $fee['fee_type'] === 'registration' || 
                                               !in_array($fee['fee_type'], ['registration', 'tuition']);
                                    });
                                    ?>
                                    <?php if (!empty($registrationFees)): ?>
                                        <?php foreach ($registrationFees as $fee): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($fee['fee_name']); ?></strong></td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?php 
                                                        if ($fee['fee_type'] === 'registration') {
                                                            echo 'Registration';
                                                        } else {
                                                            echo htmlspecialchars(ucfirst($fee['fee_type']));
                                                        }
                                                        ?>
                                                    </span>
                                                    <?php if ($fee['department_id'] === null): ?>
                                                        <span class="badge bg-warning ms-1">Common</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo number_format($fee['amount'], 2); ?></td>
                                                <td><?php echo ucfirst($fee['payment_frequency']); ?></td>
                                                <td><?php echo htmlspecialchars($fee['academic_year']); ?></td>
                                                <td>Semester <?php echo (int)$fee['semester']; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $fee['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($fee['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="action-pill-group">
                                                        <button type="button" class="action-pill action-pill-edit" title="Update Registration Fee"
                                                                onclick="editRegistrationFee(<?php echo $fee['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="action-pill action-pill-delete" title="Delete Fee"
                                                                onclick="deleteFee(<?php echo $fee['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                <div class="text-muted">
                                                    <i class="fas fa-info-circle"></i> No registration or other fees found. Click "Add Registration Fee" to create one.
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Tuition Fees Section -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-graduation-cap"></i> Tuition Fees</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Fee Name</th>
                                        <th>Amount</th>
                                        <th>Department</th>
                                        <th>Academic Year</th>
                                        <th>Semester</th>
                                        <th>Payment Frequency</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $tuitionFees = array_filter($feeStructures, function($fee) {
                                        return $fee['fee_type'] === 'tuition';
                                    });
                                    ?>
                                    <?php if (!empty($tuitionFees)): ?>
                                        <?php foreach ($tuitionFees as $fee): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($fee['fee_name']); ?></strong></td>
                                                <td><?php echo number_format($fee['amount'], 2); ?></td>
                                                <td>
                                                    <?php if ($fee['department_id'] === null): ?>
                                                        <span class="badge bg-warning">All Departments</span>
                                                    <?php else: ?>
                                                        <?php echo htmlspecialchars($fee['department_name'] ?? 'N/A'); ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($fee['academic_year']); ?></td>
                                                <td>Semester <?php echo (int)$fee['semester']; ?></td>
                                                <td><?php echo ucfirst($fee['payment_frequency']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $fee['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($fee['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="action-pill-group">
                                                        <button type="button" class="action-pill action-pill-edit" title="Edit Tuition Fee"
                                                                onclick="editFee(<?php echo $fee['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="action-pill action-pill-delete" title="Delete Fee"
                                                                onclick="deleteFee(<?php echo $fee['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                <div class="text-muted">
                                                    <i class="fas fa-info-circle"></i> No tuition fees found. Click "Add Tuition Fee" to create one.
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Fee Structure Modal -->
<div class="modal fade" id="addFeeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Fee Structure</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addFeeForm">
                <input type="hidden" name="action" value="add_fee_structure">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="department_id">
                            <option value="">Select Department (Optional - Leave blank for common fee)</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Leave blank to create a common fee that applies to all departments</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fee Name *</label>
                        <input type="text" class="form-control" name="fee_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fee Type *</label>
                        <select class="form-select" name="fee_type" id="add_fee_type_select" required onchange="toggleFeeTypeInput('add')">
                            <option value="">Select Fee Type</option>
                            <option value="registration">Registration Fee</option>
                            <option value="tuition">Tuition Fee</option>
                            <option value="other">Other Fee Type (Specify Below)</option>
                        </select>
                    </div>
                    <div class="mb-3" id="add_other_fee_type_div" style="display: none;">
                        <label class="form-label">Specify Fee Type *</label>
                        <textarea class="form-control" name="other_fee_type" id="add_other_fee_type" rows="2" placeholder="Enter the specific fee type (e.g., Library Fee, Laboratory Fee, Sports Fee, etc.)"></textarea>
                        <small class="text-muted">Please specify the exact fee type you want to add.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount *</label>
                        <input type="number" class="form-control" name="amount" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Frequency *</label>
                        <select class="form-select" name="payment_frequency" required>
                            <option value="once">Once</option>
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="semester">Semester</option>
                            <option value="annually">Annually</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year *</label>
                            <input type="text" class="form-control" name="academic_year" value="<?php echo date('Y') . '/' . (date('Y') + 1); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester *</label>
                            <select class="form-select" name="semester" required>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Fee Structure</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Registration Fee Modal -->
<div class="modal fade" id="registrationFeeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add Registration Fee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="registrationFeeForm">
                <input type="hidden" name="action" value="add_fee_structure">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Fee Name *</label>
                        <input type="text" class="form-control" name="fee_name" value="Common Registration Fee" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fee Type *</label>
                        <select class="form-select" name="fee_type" id="fee_type_select" required onchange="toggleFeeTypeInput()">
                            <option value="registration">Registration Fee</option>
                            <option value="tuition">Tuition Fee</option>
                            <option value="other">Other Fee Type (Specify Below)</option>
                        </select>
                    </div>
                    <div class="mb-3" id="other_fee_type_div" style="display: none;">
                        <label class="form-label">Specify Fee Type *</label>
                        <textarea class="form-control" name="other_fee_type" id="other_fee_type" rows="2" placeholder="Enter the specific fee type (e.g., Library Fee, Laboratory Fee, Sports Fee, etc.)"></textarea>
                        <small class="text-muted">Please specify the exact fee type you want to add.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount *</label>
                        <input type="number" class="form-control" name="amount" value="10000" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Frequency *</label>
                        <select class="form-select" name="payment_frequency" required>
                            <option value="once" selected>Once</option>
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="semester">Semester</option>
                            <option value="annually">Annually</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year *</label>
                            <input type="text" class="form-control" name="academic_year" value="<?php echo date('Y') . '/' . (date('Y') + 1); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester *</label>
                            <select class="form-select" name="semester" required>
                                <option value="1" selected>Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select>
                        </div>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <strong>Note:</strong> This registration fee will apply to ALL departments in the institution.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Add Registration Fee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Fee Structure Modal -->
<div class="modal fade" id="editFeeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Fee Structure</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editFeeForm">
                <input type="hidden" name="action" value="edit_fee_structure">
                <input type="hidden" name="fee_id" id="edit_fee_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="department_id" id="edit_department_id" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fee Name *</label>
                        <input type="text" class="form-control" name="fee_name" id="edit_fee_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fee Type *</label>
                        <select class="form-select" name="fee_type" id="edit_fee_type" required onchange="toggleFeeTypeInput('edit')">
                            <option value="">Select Type</option>
                            <option value="registration">Registration Fee</option>
                            <option value="tuition">Tuition Fee</option>
                            <option value="other">Other Fee Type (Specify Below)</option>
                        </select>
                    </div>
                    <div class="mb-3" id="edit_other_fee_type_div" style="display: none;">
                        <label class="form-label">Specify Fee Type *</label>
                        <textarea class="form-control" name="other_fee_type" id="edit_other_fee_type" rows="2" placeholder="Enter the specific fee type (e.g., Library Fee, Laboratory Fee, Sports Fee, etc.)"></textarea>
                        <small class="text-muted">Please specify the exact fee type you want to add.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount *</label>
                        <input type="number" class="form-control" name="amount" id="edit_amount" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Frequency *</label>
                        <select class="form-select" name="payment_frequency" id="edit_payment_frequency" required>
                            <option value="once">Once</option>
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="semester">Semester</option>
                            <option value="annually">Annually</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year *</label>
                            <input type="text" class="form-control" name="academic_year" id="edit_academic_year" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester *</label>
                            <select class="form-select" name="semester" id="edit_semester" required>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="edit_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Fee Structure</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mark as Paid Modal -->
<div class="modal fade" id="markPaidModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Mark Fee as Paid</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="markPaidForm">
                <input type="hidden" name="action" value="mark_fee_paid">
                <input type="hidden" name="student_fee_id" id="payment_student_fee_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Payment Method *</label>
                        <select class="form-select" name="payment_method" required>
                            <option value="">Select Method</option>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="cheque">Cheque</option>
                            <option value="credit_card">Credit Card</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference Number</label>
                        <input type="text" class="form-control" name="reference_number" placeholder="Transaction reference">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="Additional payment notes"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Mark as Paid</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Fee Structure Management JavaScript

// Toggle Fee Type Input
function toggleFeeTypeInput(modal = 'registration') {
    const prefix = modal === 'add' ? 'add_' : (modal === 'edit' ? 'edit_' : '');
    const feeTypeSelect = document.getElementById(prefix + 'fee_type_select');
    const otherFeeTypeDiv = document.getElementById(prefix + 'other_fee_type_div');
    
    if (feeTypeSelect && otherFeeTypeDiv) {
        if (feeTypeSelect.value === 'other') {
            otherFeeTypeDiv.style.display = 'block';
            document.getElementById(prefix + 'other_fee_type').setAttribute('required', 'required');
        } else {
            otherFeeTypeDiv.style.display = 'none';
            document.getElementById(prefix + 'other_fee_type').removeAttribute('required');
        }
    }
}

// Open Add Fee Modal
function openAddFeeModal() {
    const modal = new bootstrap.Modal(document.getElementById('addFeeModal'));
    modal.show();
}

// Open Registration Fee Modal
function openRegistrationFeeModal() {
    const modal = new bootstrap.Modal(document.getElementById('registrationFeeModal'));
    modal.show();
}

// Edit Registration Fee
function editRegistrationFee(feeId) {
    // Get fee data from registration fees table
    const row = document.querySelector(`#fee-structures tr:has(button[onclick="editRegistrationFee(${feeId})"])`);
    if (!row) {
        alert('Error: Could not find registration fee data');
        return;
    }
    
    const cells = row.getElementsByTagName('td');
    
    // Extract data from table cells
    const feeData = {
        id: feeId,
        fee_name: cells[0].textContent.trim(),
        fee_type: cells[1].textContent.trim().replace('Common', '').trim(),
        amount: cells[2].textContent.replace(/[^0-9.]/g, ''),
        payment_frequency: cells[3].textContent.trim().toLowerCase(),
        academic_year: cells[4].textContent.trim(),
        semester: cells[5].textContent.replace('Semester ', '').trim(),
        status: cells[6].textContent.trim().toLowerCase()
    };
    
    // Populate edit modal
    document.getElementById('edit_fee_id').value = feeData.id;
    document.getElementById('edit_fee_name').value = feeData.fee_name;
    document.getElementById('edit_fee_type').value = feeData.fee_type;
    document.getElementById('edit_amount').value = feeData.amount;
    document.getElementById('edit_payment_frequency').value = feeData.payment_frequency;
    document.getElementById('edit_academic_year').value = feeData.academic_year;
    document.getElementById('edit_semester').value = feeData.semester;
    document.getElementById('edit_status').value = feeData.status;
    
    // Hide department dropdown for common fees (registration and other fees)
    const departmentDiv = document.getElementById('edit_department_id').closest('.mb-3');
    if (departmentDiv) {
        departmentDiv.style.display = 'none';
    }
    
    // Set department_id to empty for common fees
    document.getElementById('edit_department_id').value = '';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('editFeeModal'));
    modal.show();
}

// Edit Fee Structure
function editFee(feeId) {
    // Get fee data from table row
    const row = document.querySelector(`tr:has(button[onclick="editFee(${feeId})"])`);
    if (!row) {
        alert('Error: Could not find fee data');
        return;
    }
    
    const cells = row.getElementsByTagName('td');
    
    // Extract data from table cells
    const feeData = {
        id: feeId,
        fee_name: cells[0].textContent.trim(),
        amount: cells[1].textContent.replace(/[^0-9.]/g, ''),
        department: cells[2].textContent.trim(),
        academic_year: cells[3].textContent.trim(),
        semester: cells[4].textContent.replace('Semester ', '').trim(),
        payment_frequency: cells[5].textContent.trim().toLowerCase(),
        status: cells[6].textContent.trim().toLowerCase()
    };
    
    // Populate edit modal
    document.getElementById('edit_fee_id').value = feeData.id;
    document.getElementById('edit_fee_name').value = feeData.fee_name;
    document.getElementById('edit_amount').value = feeData.amount;
    document.getElementById('edit_academic_year').value = feeData.academic_year;
    document.getElementById('edit_semester').value = feeData.semester;
    document.getElementById('edit_payment_frequency').value = feeData.payment_frequency;
    document.getElementById('edit_status').value = feeData.status;
    
    // Handle department dropdown for tuition fees
    const departmentDiv = document.getElementById('edit_department_id').closest('.mb-3');
    const departmentSelect = document.getElementById('edit_department_id');
    
    if (departmentDiv) {
        departmentDiv.style.display = 'block';
    }
    
    // Set department based on the department cell and disable it
    if (feeData.department.includes('All Departments')) {
        departmentSelect.value = '';
    } else {
        // Find and select the matching department
        for (let option of departmentSelect.options) {
            if (option.text === feeData.department) {
                departmentSelect.value = option.value;
                break;
            }
        }
    }
    
    // Disable department selection to prevent changes
    departmentSelect.disabled = true;
    departmentSelect.style.backgroundColor = '#e9ecef';
    departmentSelect.style.cursor = 'not-allowed';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('editFeeModal'));
    modal.show();
}

// Delete Fee Structure
function deleteFee(feeId) {
    if (confirm('Are you sure you want to delete this fee structure? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'fee_structure.php';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete_fee_structure';
        
        const feeIdInput = document.createElement('input');
        feeIdInput.type = 'hidden';
        feeIdInput.name = 'fee_id';
        feeIdInput.value = feeId;
        
        form.appendChild(actionInput);
        form.appendChild(feeIdInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Mark Fee as Paid
function markAsPaid(studentFeeId) {
    document.getElementById('payment_student_fee_id').value = studentFeeId;
    const modal = new bootstrap.Modal(document.getElementById('markPaidModal'));
    modal.show();
}

// View Payment Details
function viewPaymentDetails(studentFeeId) {
    // This would show payment details in a modal
    alert('Payment details functionality coming soon!');
}

// Export Student Fees
function exportStudentFees() {
    // This would export student fees to Excel/CSV
    alert('Export functionality coming soon!');
}

// Form submissions
document.getElementById('addFeeForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    // Handle other_fee_type if fee_type is 'other'
    const feeType = formData.get('fee_type');
    if (feeType === 'other') {
        const otherFeeType = formData.get('other_fee_type');
        if (otherFeeType) {
            formData.set('fee_type', otherFeeType);
        }
    }
    
    fetch('fee_structure.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        console.log('Add fee structure response:', data.substring(0, 200));
        
        // Check if response contains success indicators
        if (data.includes('Fee structure added successfully') || 
            data.includes('Fee Structure Management') || 
            data.includes('<!DOCTYPE html>')) {
            // Success - the page redirected, which means it worked
            bootstrap.Modal.getInstance(document.getElementById('addFeeModal')).hide();
            location.reload();
        } else if (data.includes('Error:')) {
            alert('Error adding fee structure: ' + data);
        } else {
            // Assume success if no error message and we got HTML
            bootstrap.Modal.getInstance(document.getElementById('addFeeModal')).hide();
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error adding fee structure');
    });
});

document.getElementById('registrationFeeForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    // For registration fee, we set department_id to empty string to make it NULL in database
    // This makes it apply to all departments
    formData.set('department_id', '');
    
    fetch('fee_structure.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        console.log('Registration fee response:', data.substring(0, 200));
        
        // Check if response contains success indicators
        if (data.includes('Fee structure added successfully') || 
            data.includes('Fee Structure Management') || 
            data.includes('<!DOCTYPE html>')) {
            // Success - the page redirected, which means it worked
            bootstrap.Modal.getInstance(document.getElementById('registrationFeeModal')).hide();
            location.reload();
        } else if (data.includes('Error:')) {
            alert('Error adding registration fee: ' + data);
        } else {
            // Assume success if no error message and we got HTML
            bootstrap.Modal.getInstance(document.getElementById('registrationFeeModal')).hide();
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error adding registration fee');
    });
});

document.getElementById('editFeeForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch('fee_structure.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        if (data.includes('Error:')) {
            alert('Error updating fee structure: ' + data);
        } else {
            bootstrap.Modal.getInstance(document.getElementById('editFeeModal')).hide();
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating fee structure');
    });
});

document.getElementById('markPaidForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch('fee_structure.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        if (data.includes('Error:')) {
            alert('Error marking fee as paid: ' + data);
        } else {
            bootstrap.Modal.getInstance(document.getElementById('markPaidModal')).hide();
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error marking fee as paid');
    });
});
</script>

<style>
/* Action Pill Styles - Matching students.php */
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
</style>

<?php include '../includes/footer.php'; ?>
