<?php
require_once 'includes/header.php';
$pageTitle = 'Financial Reports';
$pageSubtitle = 'Financial analytics and payment reports';

$db = new Database();

// Get filter parameters
$reportType = $_GET['type'] ?? 'overview';
$month = $_GET['month'] ?? date('Y-m');
$year = $_GET['year'] ?? date('Y');

// Get financial statistics
$financialStats = $db->fetchRow("
    SELECT
        COUNT(*) as total_payments,
        SUM(amount) as total_amount,
        AVG(amount) as average_payment,
        MAX(amount) as highest_payment,
        MIN(amount) as lowest_payment,
        SUM(CASE WHEN payment_method = 'cash' THEN amount END) as cash_total,
        SUM(CASE WHEN payment_method = 'card' THEN amount END) as card_total,
        COUNT(CASE WHEN payment_method = 'cash' THEN 1 END) as cash_count,
        COUNT(CASE WHEN payment_method = 'card' THEN 1 END) as card_count
    FROM payments
    WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?
", [$month]);

// Get monthly revenue trends
$monthlyRevenue = $db->fetchAll("
    SELECT
        DATE_FORMAT(payment_date, '%Y-%m') as month,
        SUM(amount) as total_revenue,
        COUNT(*) as payment_count,
        AVG(amount) as average_payment
    FROM payments
    WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
    ORDER BY month DESC
");

// Get payment method distribution
$paymentMethods = $db->fetchAll("
    SELECT
        payment_method,
        COUNT(*) as count,
        SUM(amount) as total_amount,
        AVG(amount) as average_amount
    FROM payments
    WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?
    GROUP BY payment_method
", [$month]);

// Get outstanding payments (students with balances)
$outstandingPayments = $db->fetchAll("
    SELECT
        u.first_name,
        u.last_name,
        s.id as student_id,
        s.registration_number,
        c.name as class_name,
        COALESCE(SUM(p.amount), 0) as paid_amount,
        0 as outstanding_amount,
        0 as remaining_balance
    FROM users u
    LEFT JOIN students s ON u.id = s.user_id
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN payments p ON s.id = p.student_id
    WHERE u.role = 'student'
    GROUP BY u.id, u.first_name, u.last_name, s.id, s.registration_number, c.name
    ORDER BY paid_amount DESC
    LIMIT 20
");

// Get revenue by class
$revenueByClass = $db->fetchAll("
    SELECT
        c.name as class_name,
        COUNT(DISTINCT s.id) as student_count,
        COUNT(p.id) as payment_count,
        SUM(p.amount) as total_revenue,
        AVG(p.amount) as average_payment
    FROM classes c
    LEFT JOIN students s ON c.id = s.class_id
    LEFT JOIN users u ON s.user_id = u.id AND u.role = 'student'
    LEFT JOIN payments p ON s.id = p.student_id
    GROUP BY c.id, c.name
    ORDER BY total_revenue DESC
");

// Get payment trends by day of week
$paymentTrends = $db->fetchAll("
    SELECT
        DAYNAME(payment_date) as day_name,
        DAYOFWEEK(payment_date) as day_number,
        COUNT(*) as payment_count,
        SUM(amount) as total_amount
    FROM payments
    WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?
    GROUP BY DAYNAME(payment_date), DAYOFWEEK(payment_date)
    ORDER BY day_number
", [$month]);
?>

<div class="row">
    <!-- Summary Cards -->
    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card primary">
            <div class="stats-card-icon primary"><i class="fas fa-dollar-sign"></i></div>
            <div class="stats-card-number">$<?php echo number_format($financialStats['total_amount'], 2); ?></div>
            <div class="stats-card-label">Total Revenue</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green"><i class="fas fa-credit-card"></i></div>
            <div class="stats-card-number">$<?php echo number_format($financialStats['card_total'], 2); ?></div>
            <div class="stats-card-label">Card Payments</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow"><i class="fas fa-money-bill"></i></div>
            <div class="stats-card-number">$<?php echo number_format($financialStats['cash_total'], 2); ?></div>
            <div class="stats-card-label">Cash Payments</div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="stats-card blue">
            <div class="stats-card-icon blue"><i class="fas fa-chart-line"></i></div>
            <div class="stats-card-number">$<?php echo number_format($financialStats['average_payment'], 2); ?></div>
            <div class="stats-card-label">Average Payment</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Report Type</label>
                <select class="form-select" name="type">
                    <option value="overview" <?php echo $reportType === 'overview' ? 'selected' : ''; ?>>Overview</option>
                    <option value="outstanding" <?php echo $reportType === 'outstanding' ? 'selected' : ''; ?>>Outstanding Payments</option>
                    <option value="revenue" <?php echo $reportType === 'revenue' ? 'selected' : ''; ?>>Revenue Analysis</option>
                    <option value="methods" <?php echo $reportType === 'methods' ? 'selected' : ''; ?>>Payment Methods</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Month</label>
                <input type="month" class="form-control" name="month" value="<?php echo $month; ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                <a href="financial-reports.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if ($reportType === 'overview'): ?>
    <!-- Overview Report -->
    <div class="row">
        <!-- Payment Methods Distribution -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment Methods Distribution</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($paymentMethods)): ?>
                        <p class="text-muted mb-0">No payment data available for this period.</p>
                    <?php else: ?>
                        <canvas id="paymentMethodsChart" width="400" height="300"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Monthly Revenue Trends -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Monthly Revenue Trends</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($monthlyRevenue)): ?>
                        <p class="text-muted mb-0">No revenue data available.</p>
                    <?php else: ?>
                        <canvas id="revenueChart" width="400" height="300"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Key Financial Metrics -->
    <div class="row mt-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment Statistics</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-success bg-opacity-10 rounded">
                                <h4 class="text-success">$<?php echo number_format($financialStats['highest_payment'], 2); ?></h4>
                                <small class="text-muted">Highest Payment</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-warning bg-opacity-10 rounded">
                                <h4 class="text-warning">$<?php echo number_format($financialStats['lowest_payment'], 2); ?></h4>
                                <small class="text-muted">Lowest Payment</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-info bg-opacity-10 rounded">
                                <h4 class="text-info"><?php echo number_format($financialStats['total_payments']); ?></h4>
                                <small class="text-muted">Total Transactions</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-primary bg-opacity-10 rounded">
                                <h4 class="text-primary">
                                    <?php
                                    $cardPercentage = $financialStats['total_payments'] > 0 ?
                                        round(($financialStats['card_count'] / $financialStats['total_payments']) * 100, 1) : 0;
                                    echo $cardPercentage;
                                    ?>%
                                </h4>
                                <small class="text-muted">Card Usage</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Revenue by Class</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($revenueByClass)): ?>
                        <p class="text-muted mb-0">No revenue data by class.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Class</th>
                                        <th>Students</th>
                                        <th>Total Revenue</th>
                                        <th>Avg Payment</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($revenueByClass, 0, 5) as $class): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($class['class_name']); ?></strong></td>
                                            <td><?php echo number_format($class['student_count']); ?></td>
                                            <td><span class="badge bg-success">$<?php echo number_format($class['total_revenue'], 2); ?></span></td>
                                            <td>$<?php echo number_format($class['average_payment'], 2); ?></td>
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

<?php elseif ($reportType === 'outstanding'): ?>
    <!-- Outstanding Payments Report -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Outstanding Payments</h5>
                <div>
                    <button class="btn btn-outline-warning btn-sm me-2" onclick="sendReminders()">
                        <i class="fas fa-bell"></i> Send Reminders
                    </button>
                    <button class="btn btn-outline-primary btn-sm" onclick="exportReport('outstanding')">
                        <i class="fas fa-download"></i> Export Report
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Attention:</strong> The following students have outstanding balances. Consider sending payment reminders.
            </div>

            <div class="table-responsive">
                <table class="table table-hover" id="outstandingTable">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Paid Amount</th>
                            <th>Outstanding</th>
                            <th>Remaining Balance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($outstandingPayments as $student): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($student['student_id']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                <td>$<?php echo number_format($student['paid_amount'], 2); ?></td>
                                <td>$<?php echo number_format($student['outstanding_amount'], 2); ?></td>
                                <td>
                                    <span class="badge bg-danger">$<?php echo number_format($student['remaining_balance'], 2); ?></span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewPaymentHistory(<?php echo $student['student_id']; ?>)">
                                            <i class="fas fa-history"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-success" onclick="recordPayment(<?php echo $student['student_id']; ?>)">
                                            <i class="fas fa-plus"></i>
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

<?php elseif ($reportType === 'revenue'): ?>
    <!-- Revenue Analysis Report -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Revenue Analysis by Class</h5>
                <button class="btn btn-outline-primary btn-sm" onclick="exportReport('revenue')">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Total Students</th>
                            <th>Payment Count</th>
                            <th>Total Revenue</th>
                            <th>Average Payment</th>
                            <th>Collection Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($revenueByClass as $class): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($class['class_name']); ?></strong></td>
                                <td><?php echo number_format($class['student_count']); ?></td>
                                <td><?php echo number_format($class['payment_count']); ?></td>
                                <td><span class="badge bg-success">$<?php echo number_format($class['total_revenue'], 2); ?></span></td>
                                <td>$<?php echo number_format($class['average_payment'], 2); ?></td>
                                <td>
                                    <?php
                                    $collectionRate = $class['student_count'] > 0 ?
                                        round(($class['payment_count'] / $class['student_count']) * 100, 1) : 0;
                                    ?>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar <?php echo $collectionRate >= 80 ? 'bg-success' : ($collectionRate >= 60 ? 'bg-warning' : 'bg-danger'); ?>"
                                             style="width: <?php echo $collectionRate; ?>%">
                                            <?php echo $collectionRate; ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'methods'): ?>
    <!-- Payment Methods Analysis -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Payment Methods Analysis</h5>
                <button class="btn btn-outline-primary btn-sm" onclick="exportReport('methods')">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-6">
                    <h6>Payment Method Breakdown</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th>Count</th>
                                    <th>Total Amount</th>
                                    <th>Average</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paymentMethods as $method): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-<?php echo $method['payment_method'] === 'card' ? 'credit-card' : 'money-bill'; ?> me-2"></i>
                                            <?php echo ucfirst($method['payment_method']); ?>
                                        </td>
                                        <td><?php echo number_format($method['count']); ?></td>
                                        <td>$<?php echo number_format($method['total_amount'], 2); ?></td>
                                        <td>$<?php echo number_format($method['average_amount'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="col-lg-6">
                    <h6>Payment Trends by Day</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Day</th>
                                    <th>Payments</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                                foreach ($paymentTrends as $trend):
                                ?>
                                    <tr>
                                        <td><?php echo $trend['day_name']; ?></td>
                                        <td><?php echo number_format($trend['payment_count']); ?></td>
                                        <td>$<?php echo number_format($trend['total_amount'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Initialize charts
<?php if (!empty($paymentMethods)): ?>
const paymentMethodsData = <?php echo json_encode($paymentMethods); ?>;
const paymentMethodsCtx = document.getElementById('paymentMethodsChart').getContext('2d');
new Chart(paymentMethodsCtx, {
    type: 'doughnut',
    data: {
        labels: paymentMethodsData.map(item => item.payment_method.charAt(0).toUpperCase() + item.payment_method.slice(1)),
        datasets: [{
            data: paymentMethodsData.map(item => item.total_amount),
            backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
<?php endif; ?>

<?php if (!empty($monthlyRevenue)): ?>
const revenueData = <?php echo json_encode($monthlyRevenue); ?>;
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: revenueData.map(item => item.month),
        datasets: [{
            label: 'Monthly Revenue',
            data: revenueData.map(item => parseFloat(item.total_revenue)),
            borderColor: '#28a745',
            backgroundColor: 'rgba(40,167,69,0.1)',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '$' + value.toLocaleString();
                    }
                }
            }
        }
    }
});
<?php endif; ?>

// Initialize DataTable for outstanding payments
$(document).ready(function() {
    $('#outstandingTable').DataTable({
        "order": [[ 4, "desc" ]],
        "pageLength": 25,
        "responsive": true
    });
});

function exportReport(type) {
    const url = new URL(window.location);
    url.pathname = url.pathname.replace('financial-reports.php', 'api/export-financial-report.php');
    url.searchParams.set('report_type', type);
    url.searchParams.set('month', '<?php echo $month; ?>');
    window.open(url.toString(), '_blank');
}

function sendReminders() {
    if (confirm('Send payment reminders to all students with outstanding balances?')) {
        fetch('api/send-payment-reminders.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message || 'Reminders sent successfully!');
        })
        .catch(error => {
            alert('Error sending reminders: ' + error.message);
        });
    }
}

function viewPaymentHistory(studentId) {
    window.location.href = `payment-history.php?student=${studentId}`;
}

function recordPayment(studentId) {
    window.location.href = `record-payment.php?student=${studentId}`;
}
</script>

<style>
.stats-card {
    border: none;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.stats-card-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    margin-bottom: 10px;
}

.stats-card-icon.primary { background: rgba(0,123,255,0.1); color: #007bff; }
.stats-card-icon.green { background: rgba(40,167,69,0.1); color: #28a745; }
.stats-card-icon.yellow { background: rgba(255,193,7,0.1); color: #ffc107; }
.stats-card-icon.blue { background: rgba(23,162,184,0.1); color: #17a2b8; }

.stats-card-number {
    font-size: 2rem;
    font-weight: 600;
    margin-bottom: 5px;
}

.stats-card-label {
    font-size: 0.875rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.progress {
    background-color: #e9ecef;
}
</style>

<?php require_once 'includes/footer.php'; ?>
