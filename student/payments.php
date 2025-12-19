<?php
/**
 * Student Payments & Fees Page
 * View fee structure, payment history, and make payments
 */

$pageTitle = 'Payments & Fees';
require_once 'includes/header.php';

// Get current academic year
$currentAcademicYear = getCurrentAcademicYear();

// Get student fee information
$feeStructure = $security->getDatabase()->fetchAll(
    "SELECT sf.*, ft.name as fee_type_name, ft.description as fee_type_description
     FROM student_fees sf
     JOIN fee_types ft ON sf.fee_type_id = ft.id
     WHERE sf.student_id = ? AND sf.academic_year = ?
     ORDER BY ft.name",
    [$currentUser['id'], $currentAcademicYear]
);

// Get payment history
$paymentHistory = $security->getDatabase()->fetchAll(
    "SELECT t.*, ft.name as fee_type_name, pm.name as payment_method_name
     FROM transactions t
     LEFT JOIN student_fees sf ON t.fee_id = sf.id
     LEFT JOIN fee_types ft ON sf.fee_type_id = ft.id
     LEFT JOIN payment_methods pm ON t.payment_method_id = pm.id
     WHERE t.student_id = ? AND t.type = 'payment'
     ORDER BY t.created_at DESC
     LIMIT 20",
    [$currentUser['id']]
);

// Calculate totals
$totalFees = array_sum(array_column($feeStructure, 'amount'));
$totalPaid = array_sum(array_column($paymentHistory, 'amount'));
$balance = $totalFees - $totalPaid;

// Get payment methods
$paymentMethods = $security->getDatabase()->fetchAll(
    "SELECT * FROM payment_methods WHERE status = 'active' ORDER BY name"
);

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['make_payment'])) {
    $security->validateCSRF();
    
    $feeId = (int)$_POST['fee_id'];
    $amount = (float)$_POST['amount'];
    $paymentMethodId = (int)$_POST['payment_method_id'];
    $reference = sanitize($_POST['reference'] ?? '');
    
    // Validate payment
    $fee = $security->getDatabase()->fetchRow(
        "SELECT * FROM student_fees WHERE id = ? AND student_id = ?",
        [$feeId, $currentUser['id']]
    );
    
    if (!$fee) {
        setFlashMessage('Invalid fee selected.', 'error');
    } elseif ($amount <= 0 || $amount > $fee['amount']) {
        setFlashMessage('Invalid payment amount.', 'error');
    } else {
        // Create payment record
        $paymentData = [
            'student_id' => $currentUser['id'],
            'fee_id' => $feeId,
            'amount' => $amount,
            'payment_method_id' => $paymentMethodId,
            'reference_number' => $reference,
            'status' => 'pending',
            'type' => 'payment',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $result = $security->getDatabase()->insert('transactions', $paymentData);
        
        if ($result) {
            $security->logActivity('payment_initiated', ['fee_id' => $feeId, 'amount' => $amount]);
            setFlashMessage('Payment submitted successfully! It will be processed shortly.', 'success');
            redirect('payments.php');
        } else {
            setFlashMessage('Failed to process payment. Please try again.', 'error');
        }
    }
}
?>

<div class="payments-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="mb-2">Payments & Fees</h2>
                <p class="text-muted mb-0">Manage your tuition fees and payment history</p>
            </div>
            <div class="col-auto">
                <div class="fee-summary">
                    <div class="summary-item">
                        <span class="summary-label">Academic Year</span>
                        <span class="summary-value"><?php echo $currentAcademicYear; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fee Overview Grid -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo formatCurrency($totalFees); ?></h3>
                    <p class="stat-label">Total Fees</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo formatCurrency($totalPaid); ?></h3>
                    <p class="stat-label">Amount Paid</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-<?php echo $balance > 0 ? 'warning' : 'success'; ?>">
                    <i class="fas fa-<?php echo $balance > 0 ? 'exclamation-triangle' : 'check-double'; ?>"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-value"><?php echo formatCurrency($balance); ?></h3>
                    <p class="stat-label">Outstanding Balance</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Fee Structure -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-list-alt text-primary me-2"></i>
                        Fee Structure - <?php echo $currentAcademicYear; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($feeStructure)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Fee Type</th>
                                        <th>Description</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($feeStructure as $fee): ?>
                                        <?php
                                        $feePaid = array_sum(array_column(
                                            array_filter($paymentHistory, fn($p) => $p['fee_id'] == $fee['id']),
                                            'amount'
                                        ));
                                        $feeBalance = $fee['amount'] - $feePaid;
                                        $status = $feeBalance <= 0 ? 'paid' : ($feePaid > 0 ? 'partial' : 'unpaid');
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($fee['fee_type_name']); ?></strong>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($fee['fee_type_description'] ?? 'No description'); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?php echo formatCurrency($fee['amount']); ?></strong>
                                                <?php if ($feePaid > 0): ?>
                                                    <br><small class="text-success">Paid: <?php echo formatCurrency($feePaid); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo getPaymentStatusColor($status); ?>">
                                                    <?php echo ucfirst($status); ?>
                                                </span>
                                                <?php if ($feeBalance > 0): ?>
                                                    <br><small class="text-danger">Balance: <?php echo formatCurrency($feeBalance); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($feeBalance > 0): ?>
                                                    <button type="button" class="btn btn-primary btn-sm" 
                                                            data-bs-toggle="modal" data-bs-target="#paymentModal"
                                                            onclick="initializePayment(<?php echo $fee['id']; ?>, '<?php echo htmlspecialchars($fee['fee_type_name']); ?>', <?php echo $feeBalance; ?>)">
                                                        <i class="fas fa-credit-card me-1"></i>Pay Now
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-success">
                                                        <i class="fas fa-check-circle me-1"></i>Paid
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Fee Structure</h5>
                            <p class="text-muted">No fees have been assigned for the current academic year.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payment History -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-history text-info me-2"></i>
                        Payment History
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($paymentHistory)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Fee Type</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Reference</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($paymentHistory as $payment): ?>
                                        <tr>
                                            <td><?php echo formatDate($payment['created_at'], 'M j, Y'); ?></td>
                                            <td><?php echo htmlspecialchars($payment['fee_type_name'] ?? 'General Payment'); ?></td>
                                            <td><strong><?php echo formatCurrency($payment['amount']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($payment['payment_method_name'] ?? 'N/A'); ?></td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($payment['reference_number'] ?? 'N/A'); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo getPaymentStatusColor($payment['status']); ?>">
                                                    <?php echo ucfirst($payment['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Payment History</h5>
                            <p class="text-muted">You haven't made any payments yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Payment Summary & Quick Actions -->
        <div class="col-lg-4">
            <!-- Payment Progress -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie text-success me-2"></i>
                        Payment Progress
                    </h5>
                </div>
                <div class="card-body">
                    <?php 
                    $paymentPercentage = $totalFees > 0 ? ($totalPaid / $totalFees) * 100 : 0;
                    ?>
                    <div class="payment-progress">
                        <div class="progress-circle">
                            <div class="circle" data-percentage="<?php echo $paymentPercentage; ?>">
                                <span class="percentage"><?php echo number_format($paymentPercentage, 1); ?>%</span>
                            </div>
                        </div>
                        <div class="progress-info">
                            <div class="info-item">
                                <span class="label">Paid:</span>
                                <span class="value"><?php echo formatCurrency($totalPaid); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Remaining:</span>
                                <span class="value text-warning"><?php echo formatCurrency($balance); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Payment -->
            <?php if ($balance > 0): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt text-warning me-2"></i>
                            Quick Payment
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="quick-payment-info">
                            <p class="mb-3">Outstanding Balance:</p>
                            <h3 class="text-warning mb-3"><?php echo formatCurrency($balance); ?></h3>
                            <button type="button" class="btn btn-warning w-100" 
                                    data-bs-toggle="modal" data-bs-target="#paymentModal"
                                    onclick="initializeQuickPayment(<?php echo $balance; ?>)">
                                <i class="fas fa-credit-card me-2"></i>Pay Full Balance
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Payment Methods -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-credit-card text-info me-2"></i>
                        Accepted Payment Methods
                    </h5>
                </div>
                <div class="card-body">
                    <div class="payment-methods">
                        <?php foreach ($paymentMethods as $method): ?>
                            <div class="payment-method-item">
                                <div class="method-icon">
                                    <i class="fas fa-<?php echo getPaymentMethodIcon($method['name']); ?>"></i>
                                </div>
                                <div class="method-info">
                                    <div class="method-name"><?php echo htmlspecialchars($method['name']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($method['description'] ?? ''); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Make Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <?php echo CSRFProtection::field(); ?>
                <input type="hidden" name="make_payment" value="1">
                <input type="hidden" name="fee_id" id="payment_fee_id">
                
                <div class="modal-body">
                    <div class="payment-details mb-3">
                        <h6 id="payment_fee_name"></h6>
                        <p class="text-muted mb-0">Amount to pay: <span id="payment_amount_display" class="fw-bold"></span></p>
                    </div>
                    
                    <div class="mb-3">
                        <label for="amount" class="form-label">Payment Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" id="amount" name="amount" 
                                   step="0.01" min="0.01" required>
                        </div>
                        <div class="invalid-feedback">Please enter a valid amount.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="payment_method_id" class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select class="form-select" id="payment_method_id" name="payment_method_id" required>
                            <option value="">Select payment method</option>
                            <?php foreach ($paymentMethods as $method): ?>
                                <option value="<?php echo $method['id']; ?>">
                                    <?php echo htmlspecialchars($method['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select a payment method.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reference" class="form-label">Reference Number (Optional)</label>
                        <input type="text" class="form-control" id="reference" name="reference" 
                               placeholder="Transaction reference or receipt number">
                        <div class="form-text">Enter any reference number from your payment provider.</div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-credit-card me-1"></i>Submit Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.fee-summary {
    text-align: center;
}

.summary-item {
    display: flex;
    flex-direction: column;
}

.summary-label {
    font-size: 0.8rem;
    color: #6c757d;
}

.summary-value {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--student-primary);
}

.fee-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    border: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
}

.fee-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.fee-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
    margin-right: 1rem;
}

.fee-info {
    flex: 1;
}

.fee-amount {
    font-size: 1.8rem;
    font-weight: 700;
    margin: 0;
    color: var(--student-dark);
}

.fee-label {
    color: #6c757d;
    margin: 0;
    font-size: 0.9rem;
}

.payment-progress {
    text-align: center;
}

.progress-circle {
    margin-bottom: 1rem;
}

.circle {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: conic-gradient(var(--student-success) 0deg, var(--student-success) calc(var(--percentage) * 3.6deg), #e9ecef calc(var(--percentage) * 3.6deg));
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    position: relative;
}

.circle::before {
    content: '';
    position: absolute;
    width: 90px;
    height: 90px;
    border-radius: 50%;
    background: white;
}

.circle .percentage {
    position: relative;
    z-index: 1;
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--student-dark);
}

.progress-info {
    text-align: left;
}

.info-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
}

.info-item .label {
    color: #6c757d;
}

.info-item .value {
    font-weight: 600;
}

.payment-methods {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.payment-method-item {
    display: flex;
    align-items: center;
    padding: 0.75rem;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    background: #f8f9fa;
}

.method-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: var(--student-primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 0.75rem;
}

.method-info {
    flex: 1;
}

.method-name {
    font-weight: 600;
    color: var(--student-dark);
}

.quick-payment-info {
    text-align: center;
}

@media (max-width: 768px) {
    .fee-card {
        margin-bottom: 1rem;
    }
    
    .payment-methods {
        gap: 0.5rem;
    }
    
    .payment-method-item {
        padding: 0.5rem;
    }
}
</style>

<script>
function initializePayment(feeId, feeName, amount) {
    document.getElementById('payment_fee_id').value = feeId;
    document.getElementById('payment_fee_name').textContent = feeName;
    document.getElementById('payment_amount_display').textContent = formatCurrency(amount);
    document.getElementById('amount').value = amount.toFixed(2);
    document.getElementById('amount').max = amount;
}

function initializeQuickPayment(totalBalance) {
    document.getElementById('payment_fee_id').value = '';
    document.getElementById('payment_fee_name').textContent = 'Full Balance Payment';
    document.getElementById('payment_amount_display').textContent = formatCurrency(totalBalance);
    document.getElementById('amount').value = totalBalance.toFixed(2);
    document.getElementById('amount').max = totalBalance;
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

// Set CSS custom property for circle progress
document.addEventListener('DOMContentLoaded', function() {
    const circle = document.querySelector('.circle');
    if (circle) {
        const percentage = circle.dataset.percentage;
        circle.style.setProperty('--percentage', percentage);
    }
});
</script>

<?php
// Helper functions for payment status colors and icons
function getPaymentStatusColor($status) {
    switch ($status) {
        case 'paid': case 'completed': return 'success';
        case 'partial': case 'pending': return 'warning';
        case 'unpaid': case 'failed': return 'danger';
        default: return 'secondary';
    }
}

?>

<?php require_once 'includes/footer.php'; ?>
