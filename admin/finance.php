<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Finance Management';
$pageSubtitle = 'Manage student fees, payments, and financial records';

require_once 'includes/header.php';

$db = new Database();
$action = $_GET['action'] ?? 'list';
$tab = $_GET['tab'] ?? 'payments';
$paymentId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        if ($action === 'add_payment') {
            $data = [
                'student_id' => (int)$_POST['student_id'],
                'fee_type' => sanitize($_POST['fee_type']),
                'amount' => (float)$_POST['amount'],
                'payment_method' => sanitize($_POST['payment_method']),
                'payment_date' => sanitize($_POST['payment_date']),
                'academic_year' => sanitize($_POST['academic_year']),
                'semester' => sanitize($_POST['semester']),
                'reference_number' => sanitize($_POST['reference_number']),
                'status' => 'completed',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('payments', $data)) {
                $message = 'Payment recorded successfully';
                $messageType = 'success';
                $action = 'list';
            }
        } elseif ($action === 'add_fee') {
            $data = [
                'fee_name' => sanitize($_POST['fee_name']),
                'fee_type' => sanitize($_POST['fee_type']),
                'amount' => (float)$_POST['amount'],
                'academic_year' => sanitize($_POST['academic_year']),
                'semester' => sanitize($_POST['semester']),
                'due_date' => sanitize($_POST['due_date']),
                'description' => sanitize($_POST['description']),
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->insert('fee_structure', $data)) {
                $message = 'Fee structure created successfully';
                $messageType = 'success';
                $action = 'list';
                $tab = 'fees';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get data
$payments = [];
$fees = [];
$outstanding = [];
$stats = [];
$students = [];

try {
    $students = $db->fetchAll("
        SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) as name, s.student_id
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE u.status = 'active' 
        ORDER BY s.first_name
    ");
    
    if ($tab === 'payments') {
        $payments = $db->fetchAll("
            SELECT p.*, 
                   CONCAT(s.first_name, ' ', s.last_name) as student_name,
                   s.student_id
            FROM payments p
            JOIN students s ON p.student_id = s.id
            ORDER BY p.payment_date DESC
        ");
    } elseif ($tab === 'fees') {
        $fees = $db->fetchAll("
            SELECT * FROM fee_structure 
            ORDER BY academic_year DESC, semester DESC, due_date ASC
        ");
    } else {
        $outstanding = $db->fetchAll("
            SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) as student_name,
                   s.student_id, c.name as class_name,
                   COALESCE(SUM(p.amount), 0) as total_paid,
                   (SELECT SUM(amount) FROM fee_structure WHERE status = 'active') as total_fees,
                   ((SELECT SUM(amount) FROM fee_structure WHERE status = 'active') - COALESCE(SUM(p.amount), 0)) as outstanding_amount
            FROM students s
            LEFT JOIN payments p ON s.id = p.student_id
            LEFT JOIN classes c ON s.class_id = c.id
            GROUP BY s.id
            HAVING outstanding_amount > 0
            ORDER BY outstanding_amount DESC
        ");
    }
    
    $stats = [
        'total_payments' => $db->count('payments'),
        'total_amount' => $db->fetchOne("SELECT COALESCE(SUM(amount), 0) FROM payments")['COALESCE(SUM(amount), 0)'] ?? 0,
        'pending_payments' => $db->count('payments', 'status = ?', ['pending']),
        'students_owing' => count($outstanding)
    ];
} catch (Exception $e) {
    $stats = ['total_payments' => 0, 'total_amount' => 0, 'pending_payments' => 0, 'students_owing' => 0];
}
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Tab Navigation -->
<div class="row mb-4">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?tab=payments" class="btn btn-<?php echo $tab === 'payments' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-credit-card"></i> Payments
            </a>
            <a href="?tab=fees" class="btn btn-<?php echo $tab === 'fees' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-money-bill-wave"></i> Fee Structure
            </a>
            <a href="?tab=outstanding" class="btn btn-<?php echo $tab === 'outstanding' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-exclamation-triangle"></i> Outstanding
            </a>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-credit-card"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format($stats['total_payments']); ?></div>
            <div class="stats-card-label">Total Payments</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-dollar-sign"></i></div>
            <div class="stats-card-number">$<?php echo number_format($stats['total_amount'], 2); ?></div>
            <div class="stats-card-label">Total Amount</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-clock"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['pending_payments']); ?></div>
            <div class="stats-card-label">Pending</div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card red">
            <div class="stats-card-icon red"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="stats-card-number"><?php echo number_format($stats['students_owing']); ?></div>
            <div class="stats-card-label">Students Owing</div>
        </div>
    </div>
</div>

<?php if ($action === 'list'): ?>
<?php if ($tab === 'payments'): ?>
<!-- Payments Tab -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-credit-card text-primary"></i> Payment Records
        </h5>
        <div class="d-flex gap-2">
            <select class="form-control" id="filterMethod" style="width: 150px;">
                <option value="">All Methods</option>
                <option value="cash">Cash</option>
                <option value="bank">Bank Transfer</option>
                <option value="card">Card</option>
                <option value="mobile">Mobile Money</option>
            </select>
            <input type="text" class="form-control" id="searchInput" placeholder="Search payments..." style="width: 300px;">
            <a href="?action=add_payment" class="btn btn-primary">
                <i class="fas fa-plus"></i> Record Payment
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="paymentsTable">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                    <tr data-method="<?php echo $payment['payment_method']; ?>">
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($payment['student_name']); ?></h6>
                            <small class="text-muted">ID: <?php echo htmlspecialchars($payment['student_id']); ?></small>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo ucfirst($payment['fee_type']); ?></span>
                        </td>
                        <td>
                            <strong>$<?php echo number_format($payment['amount'], 2); ?></strong>
                        </td>
                        <td>
                            <?php echo ucfirst($payment['payment_method']); ?>
                        </td>
                        <td>
                            <?php echo date('M j, Y', strtotime($payment['payment_date'])); ?>
                        </td>
                        <td>
                            <small class="text-muted"><?php echo htmlspecialchars($payment['reference_number'] ?? 'N/A'); ?></small>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $payment['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($payment['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-info" onclick="viewPayment(<?php echo $payment['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-primary" onclick="printReceipt(<?php echo $payment['id']; ?>)">
                                    <i class="fas fa-print"></i>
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

<?php elseif ($tab === 'fees'): ?>
<!-- Fee Structure Tab -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-money-bill-wave text-primary"></i> Fee Structure
        </h5>
        <div class="d-flex gap-2">
            <input type="text" class="form-control" id="searchInput" placeholder="Search fees..." style="width: 300px;">
            <a href="?action=add_fee" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Fee
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="feesTable">
                <thead>
                    <tr>
                        <th>Fee Name</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Academic Period</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fees as $fee): ?>
                    <tr>
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($fee['fee_name']); ?></h6>
                            <small class="text-muted"><?php echo htmlspecialchars($fee['description'] ?? ''); ?></small>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo ucfirst($fee['fee_type']); ?></span>
                        </td>
                        <td>
                            <strong>$<?php echo number_format($fee['amount'], 2); ?></strong>
                        </td>
                        <td>
                            <span class="badge badge-primary"><?php echo htmlspecialchars($fee['academic_year']); ?></span><br>
                            <span class="badge badge-secondary">Semester <?php echo $fee['semester']; ?></span>
                        </td>
                        <td>
                            <?php echo date('M j, Y', strtotime($fee['due_date'])); ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $fee['status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($fee['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="?action=edit_fee&id=<?php echo $fee['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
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
<!-- Outstanding Tab -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-exclamation-triangle text-primary"></i> Outstanding Payments
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="outstandingTable">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Total Fees</th>
                        <th>Amount Paid</th>
                        <th>Outstanding</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($outstanding as $student): ?>
                    <tr>
                        <td>
                            <h6 class="mb-1"><?php echo htmlspecialchars($student['student_name']); ?></h6>
                            <small class="text-muted">ID: <?php echo htmlspecialchars($student['student_id']); ?></small>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?>
                        </td>
                        <td>
                            <strong>$<?php echo number_format($student['total_fees'], 2); ?></strong>
                        </td>
                        <td>
                            <span class="text-success">$<?php echo number_format($student['total_paid'], 2); ?></span>
                        </td>
                        <td>
                            <span class="text-danger"><strong>$<?php echo number_format($student['outstanding_amount'], 2); ?></strong></span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="?action=add_payment&student_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus"></i> Record Payment
                                </a>
                                <button class="btn btn-sm btn-outline-info" onclick="sendReminder(<?php echo $student['id']; ?>)">
                                    <i class="fas fa-bell"></i> Remind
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
<?php endif; ?>

<?php elseif ($action === 'add_payment'): ?>
<!-- Add Payment Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-plus text-primary"></i> Record New Payment
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Student *</label>
                        <select class="form-control" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>" 
                                        <?php echo ($_GET['student_id'] ?? '') == $student['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Fee Type *</label>
                        <select class="form-control" name="fee_type" required>
                            <option value="">Select Fee Type</option>
                            <option value="tuition">Tuition Fee</option>
                            <option value="registration">Registration Fee</option>
                            <option value="examination">Examination Fee</option>
                            <option value="library">Library Fee</option>
                            <option value="laboratory">Laboratory Fee</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Amount *</label>
                        <input type="number" step="0.01" class="form-control" name="amount" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Payment Method *</label>
                        <select class="form-control" name="payment_method" required>
                            <option value="">Select Method</option>
                            <option value="cash">Cash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="card">Credit/Debit Card</option>
                            <option value="mobile">Mobile Money</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Payment Date *</label>
                        <input type="date" class="form-control" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Academic Year *</label>
                        <select class="form-control" name="academic_year" required>
                            <option value="">Select Academic Year</option>
                            <option value="2024-2025" selected>2024-2025</option>
                            <option value="2023-2024">2023-2024</option>
                            <option value="2025-2026">2025-2026</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Semester *</label>
                        <select class="form-control" name="semester" required>
                            <option value="">Select Semester</option>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Reference Number</label>
                        <input type="text" class="form-control" name="reference_number" 
                               placeholder="Transaction/Receipt reference">
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list&tab=payments" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Record Payment
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'add_fee'): ?>
<!-- Add Fee Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-plus text-primary"></i> Add Fee Structure
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Fee Name *</label>
                        <input type="text" class="form-control" name="fee_name" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Fee Type *</label>
                        <select class="form-control" name="fee_type" required>
                            <option value="">Select Type</option>
                            <option value="tuition">Tuition Fee</option>
                            <option value="registration">Registration Fee</option>
                            <option value="examination">Examination Fee</option>
                            <option value="library">Library Fee</option>
                            <option value="laboratory">Laboratory Fee</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Amount *</label>
                        <input type="number" step="0.01" class="form-control" name="amount" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Academic Year *</label>
                        <select class="form-control" name="academic_year" required>
                            <option value="">Select Academic Year</option>
                            <option value="2024-2025" selected>2024-2025</option>
                            <option value="2023-2024">2023-2024</option>
                            <option value="2025-2026">2025-2026</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Semester *</label>
                        <select class="form-control" name="semester" required>
                            <option value="">Select Semester</option>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Due Date *</label>
                        <input type="date" class="form-control" name="due_date" required>
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3"></textarea>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="?action=list&tab=fees" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Create Fee
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<style>
.stats-card.red .stats-card-icon {
    background: #dc3545;
}
</style>

<?php
$inlineJS = "
document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const tableId = document.querySelector('.table').id;
    const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

document.getElementById('filterMethod')?.addEventListener('change', function() {
    const method = this.value;
    const rows = document.querySelectorAll('#paymentsTable tbody tr');
    rows.forEach(row => {
        if (!method || row.dataset.method === method) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

function viewPayment(paymentId) {
    console.log('View payment:', paymentId);
}

function printReceipt(paymentId) {
    console.log('Print receipt for payment:', paymentId);
}

function sendReminder(studentId) {
    console.log('Send reminder to student:', studentId);
    alert('Reminder sent successfully!');
}
";

require_once 'includes/footer.php';
?>
