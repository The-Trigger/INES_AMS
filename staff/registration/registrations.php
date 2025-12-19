<?php
$pageTitle = 'Student Registration Management';
$pageSubtitle = 'Review and approve new student registrations';

// Initialize before header to allow redirects
require_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$action = $_GET['action'] ?? 'list';
$registrationId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Email helper function
function sendRegistrationEmail($to, $subject, $body) {
    $headers = [
        'From: noreply@ines.edu',
        'Reply-To: admissions@ines.edu',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8'
    ];
    
    return mail($to, $subject, $body, implode("\r\n", $headers));
}

// Handle AJAX view request (BEFORE any HTML output)
if (isset($_GET['action']) && $_GET['action'] === 'view') {
    $id = $_GET['id'];
    $registration = $db->fetchRow("SELECT * FROM student_registrations WHERE id = ?", [$id]);
    
    if ($registration) {
        $approverName = '';
        if ($registration['approved_by']) {
            $approver = $db->fetchRow("SELECT first_name, last_name FROM users WHERE id = ?", [$registration['approved_by']]);
            if ($approver) {
                $approverName = $approver['first_name'] . ' ' . $approver['last_name'];
            }
        }
        
        $html = '
        <div class="row">
            <div class="col-md-6">
                <h6>Personal Information</h6>
                <p><strong>Name:</strong> ' . htmlspecialchars($registration['first_name'] . ' ' . $registration['last_name']) . '</p>
                <p><strong>Email:</strong> ' . htmlspecialchars($registration['email']) . '</p>
                <p><strong>Phone:</strong> ' . htmlspecialchars($registration['phone'] ?? 'N/A') . '</p>
            </div>
            <div class="col-md-6">
                <h6>Application Details</h6>
                <p><strong>Program:</strong> ' . htmlspecialchars($registration['program'] ?? 'N/A') . '</p>
                <p><strong>Status:</strong> <span class="badge bg-' . ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$registration['status']] . '">' . ucfirst($registration['status']) . '</span></p>
                <p><strong>Applied Date:</strong> ' . date('M j, Y H:i', strtotime($registration['created_at'])) . '</p>
            </div>
        </div>';
        
        if ($registration['notes']) {
            $html .= '<div class="mt-3"><h6>Notes</h6><p>' . htmlspecialchars($registration['notes']) . '</p></div>';
        }
        
        if ($approverName) {
            $html .= '<div class="mt-3"><h6>Processed By</h6><p>' . htmlspecialchars($approverName) . '</p>';
            if ($registration['approved_at']) {
                $html .= '<small class="text-muted">Processed on: ' . date('M j, Y H:i', strtotime($registration['approved_at'])) . '</small>';
            }
            $html .= '</div>';
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'html' => $html]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Registration not found']);
    }
    exit;
}

// Will be set by header.php
$departmentId = null;

// Handle form submissions (BEFORE header include to allow redirects)
if ($_POST && $action === 'approve' && $registrationId) {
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
        // Get registration details
        $registration = $db->fetchRow("
            SELECT * FROM student_registrations 
            WHERE id = ? AND status = 'pending'
        ", [$registrationId]);
        
        if (!$registration) {
            $_SESSION['toast_message'] = 'Registration not found or already processed.';
            $_SESSION['toast_type'] = 'error';
            header('Location: registrations.php');
            exit;
        }
        
        // Update registration status
        $db->update('student_registrations', [
            'status' => 'approved',
            'approved_by' => $currentUser['id'],
            'approved_at' => date('Y-m-d H:i:s'),
            'notes' => $_POST['notes'] ?? null
        ], 'id = ?', [$registrationId]);
        
        // Send approval email
        $studentName = $registration['first_name'] . ' ' . $registration['last_name'];
        $emailSubject = 'Registration Approved - INES';
        $emailBody = '
        <html>
        <body style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <div style="background: #28a745; color: white; padding: 20px; text-align: center;">
                <h1>Registration Approved!</h1>
            </div>
            <div style="padding: 20px; background: #f8f9fa;">
                <h2>Dear ' . htmlspecialchars($studentName) . ',</h2>
                <p>Congratulations! Your registration at INES has been <strong style="color: #28a745;">approved</strong>.</p>
                
                <h3>Registration Details:</h3>
                <ul>
                    <li><strong>Program:</strong> ' . htmlspecialchars($registration['program']) . '</li>
                    <li><strong>Application Date:</strong> ' . date('M j, Y', strtotime($registration['created_at'])) . '</li>
                    <li><strong>Approval Date:</strong> ' . date('M j, Y') . '</li>
                </ul>
                
                ' . (($_POST['notes'] ?? '') ? '<p><strong>Additional Notes:</strong><br>' . htmlspecialchars($_POST['notes']) . '</p>' : '') . '
                
                <p>Please contact the admissions office if you have any questions or need further assistance.</p>
                
                <p>Best regards,<br>
                INES Admissions Team</p>
            </div>
            <div style="background: #343a40; color: white; padding: 10px; text-align: center; font-size: 12px;">
                <p>&copy; ' . date('Y') . ' INES. All rights reserved.</p>
            </div>
        </body>
        </html>';
        
        sendRegistrationEmail($registration['email'], $emailSubject, $emailBody);
        
        $_SESSION['toast_message'] = 'Student registration approved successfully! Email sent to student.';
        $_SESSION['toast_type'] = 'success';
        header('Location: registrations.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error approving registration: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
        header('Location: registrations.php');
        exit;
    }
}

if ($_POST && $action === 'reject' && $registrationId) {
    // Load header early to get department ID
    ob_start();
    require_once '../includes/header.php';
    // Check if user is director_academics (has access to all departments)
    if (strtolower($userRole) === 'director_academics') {
        $departmentId = null; // null means all departments
        $departmentData = null;
    } elseif (isset($hodSecurity) && $hodSecurity) {
        $departmentId = $hodSecurity->getDepartmentId();
egrator();
        $departmentData = $hodSecurity->getDepartmentData();
    } else {
        $_SESSION['toast_message'] = 'Access denied.庆 Invalid role or security context.';
        $_SESSION['toast_type'] = 'error';
        header('Location: index.php');
        exit;
    }
    ob_end_clean();
    
    try {
        // Get registration details
        $registration = $db->fetchRow("
            SELECT * FROM student_registrations 
            WHERE id = ? AND statusgcg status = 'pending'
        ", [$registrationId]);
        
        if (!$registration) {
            $_SESSION['toast_message'] = 'Registration not found or already processed.';
            $_SESSION['toast_type'] = 'error';
            header('Location: registrations.php');
            exit;
        }
        
        // Update registration status
        $db->update('student_registrations', [
            'status' => 'rejected',
            'approved_by' => $currentUser['id'],
            'approved_at' => date('Y-m-d H:i:s'),
            'notes' => $_POST['notes'] ?? null
        ], 'id = ?', [$registrationId]);
        
        // Send rejection email
        $studentName = $registration['first_name'] . ' ' . $registration['last_name'];
        $emailSubject = 'Registration Status Update - INES';
        $emailBody = '
        <html>
        <body style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <div style="background: #dc3545; color: white; padding: 20px; text-align: center;">
                <h1>Registration Status Update</h1>
            </div>
            <div style="padding: 20px; background: #f8f9fa;">
                <h2>Dear ' . htmlspecialchars($studentName) . ',</h2>
                <p>We regret to inform you that your registration at INES has been <strong style="color: #dc3545;">not approved</strong> at this time.</p>
                
                <h3>Registration Details:</h3>
                <ul>
                    <li><strong>Program:</strong> ' . htmlspecialchars($registration['program']) . '</li>
                    <li><strong>Application Date:</strong> ' . date('M j, Y', strtotime($registration['created_at'])) . '</li>
                    <li><strong>Decision Date:</strong> ' . date('M j, Y') . '</li>
                </ul>
                
                <p><strong>Reason for Decision:</strong><br>
                ' . htmlspecialchars($_POST['notes'] ?? 'No specific reason provided.') . '</p>
                
                <p>We encourage you to review the feedback provided and consider reapplying in the future. If you have questions about this decision or need clarification, please don\'t hesitate to contact our admissions office.</p>
                
                <p>Best regards,<br>
                INES Admissions Team</p>
            </div>
            <div style="background: #343a40; color: white; padding: 10px; text-align: center; font-size: 12px;">
                <p>&copy; ' . date('Y') . ' INES. All rights reserved.</p>
            </div>
        </body>
        </html>';
        
        sendRegistrationEmail($registration['email'], $emailSubject, $emailBody);
        
        $_SESSION['toast_message'] = 'Student registration rejected. Email sent to student.';
        $_SESSION['toast_type'] = 'info';
        header('Location: registrations.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['toast_message'] = 'Error rejecting registration: ' . $e->getMessage();
        $_SESSION['toast_type'] = 'error';
        header('Location: registrations.php');
        exit;
    }
}

// Load header after form processing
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

// Fetch registrations
$registrations = [];
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

try {
    $whereConditions = [];
    $params = [];
    
    // Apply filter
    if ($filter !== 'all') {
        $whereConditions[] = "status = ?";
        $params[] = $filter;
    }
    
    // Apply search
    if (!empty($search)) {
        $whereConditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR program LIKE ?)";
        $searchParam = '%' . $search . '%';
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Debug: Log the query and parameters
    error_log("Filter: " . $filter);
    error_log("Where clause: " . $whereClause);
    error_log("Params: " . json_encode($params));
    
    $registrations = $db->fetchAll("
        SELECT sr.*, u.first_name as approver_first_name, u.last_name as approver_last_name
        FROM student_registrations sr
        LEFT JOIN users u ON sr.approved_by = u.id
        $whereClause
        ORDER BY sr.created_at DESC
    ", $params);
    
    // Debug: Log results count
    error_log("Found " . count($registrations) . " registrations");
    
} catch (Exception $e) {
    $registrations = [];
    error_log("Error fetching registrations: " . $e->getMessage());
}

// Debug: Check what statuses exist in the database
try {
    $statusCounts = $db->fetchAll("SELECT status, COUNT(*) as count FROM student_registrations GROUP BY status");
    error_log("Status counts in database:");
    foreach ($statusCounts as $sc) {
        error_log($sc['status'] . ": " . $sc['count']);
    }
} catch (Exception $e) {
    error_log("Error checking status counts: " . $e->getMessage());
}

// Calculate statistics for grids
$totalRegistrations = 0;
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

foreach ($statusCounts as $sc) {
    $totalRegistrations += $sc['count'];
    switch($sc['status']) {
        case 'pending':
            $pendingCount = $sc['count'];
            break;
        case 'approved':
            $approvedCount = $sc['count'];
            break;
        case 'rejected':
            $rejectedCount = $sc['count'];
            break;
    }
}

?>
<!-- Registration Statistics Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $totalRegistrations; ?></h3>
            <p>Total Registrations</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $pendingCount; ?></h3>
            <p>Pending</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $approvedCount; ?></h3>
            <p>Approved</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $rejectedCount; ?></h3>
            <p>Rejected</p>
        </div>
    </div>
</div>

<!-- Registrations Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-list"></i> Student Registrations
        </h5>
        <div class="d-flex gap-3 align-items-center">
            <div class="position-relative" style="width: 300px;">
                <input type="text" class="form-control form-control-sm pe-5" id="search" name="search" 
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Search by name, email, or program...">
                <button type="button" id="resetSearch" class="btn btn-sm btn-link position-absolute top-50 end-0 translate-middle-y me-1 p-0 d-none" 
                        style="color: #dc3545; text-decoration: none; z-index: 5;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <select class="form-select form-select-sm" id="filter" name="filter" style="width: 150px;">
                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="approved" <?php echo $filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="rejected" <?php echo $filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
        </div>
    </div>
    <div class="card-body py-2">
        <div id="searchStatus" class="text-muted small"></div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="registrationsTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Program</th>
                        <th>Status</th>
                        <th>Applied Date</th>
                        <th>Processed By</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registrations)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <div class="empty-state">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No registrations found</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($registrations as $registration): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($registration['first_name'] . ' ' . $registration['last_name']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($registration['email']); ?></td>
                            <td><?php echo htmlspecialchars($registration['phone'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($registration['program'] ?? 'N/A'); ?></td>
                            <td>
                                <?php
                                $statusClass = [
                                    'pending' => 'bg-warning',
                                    'approved' => 'bg-success',
                                    'rejected' => 'bg-danger'
                                ][$registration['status']] ?? 'bg-secondary';
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo ucfirst($registration['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($registration['created_at'])); ?></td>
                            <td>
                                <?php if ($registration['approver_first_name']): ?>
                                    <?php echo htmlspecialchars($registration['approver_first_name'] . ' ' . $registration['approver_last_name']); ?>
                                    <?php if ($registration['approved_at']): ?>
                                        <br><small class="text-muted"><?php echo date('M j, Y H:i', strtotime($registration['approved_at'])); ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">Not processed</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end actions-cell">
                                <div class="action-pill-group">
                                    <button type="button" class="action-pill action-pill-view" title="View Details"
                                            onclick="viewRegistration(<?php echo $registration['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($registration['status'] === 'pending'): ?>
                                        <button type="button" class="action-pill action-pill-edit" title="Approve"
                                                onclick="approveRegistration(<?php echo $registration['id']; ?>)">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="action-pill action-pill-delete" title="Reject"
                                                onclick="rejectRegistration(<?php echo $registration['id']; ?>)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- View Registration Modal -->
<div class="modal fade" id="viewRegistrationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user"></i> Registration Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="registrationDetails">
                <!-- Details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Approve Registration Modal -->
<div class="modal fade" id="approveRegistrationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-check-circle"></i> Approve Registration
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="?action=approve&id=<?php echo $registrationId; ?>">
                <div class="modal-body">
                    <p>Are you sure you want to approve this registration?</p>
                    <div class="mb-3">
                        <label for="approveNotes" class="form-label">Notes (optional)</label>
                        <textarea class="form-control" id="approveNotes" name="notes" rows="3"
                                  placeholder="Add any notes about this approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Approve Registration
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Registration Modal -->
<div class="modal fade" id="rejectRegistrationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-times-circle"></i> Reject Registration
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="?action=reject&id=<?php echo $registrationId; ?>">
                <div class="modal-body">
                    <p>Are you sure you want to reject this registration?</p>
                    <div class="mb-3">
                        <label for="rejectNotes" class="form-label">Reason for rejection <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejectNotes" name="notes" rows="3" required
                                  placeholder="Please provide a reason for rejection..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times"></i> Reject Registration
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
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

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #7f8c8d;
}

/* Reduce grid card height to match students.php */
.stats-grid .stat-card {
    padding: 20px;
    min-height: auto;
}
</style>

<script>
// Client-side search and filter functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search');
    const filterSelect = document.getElementById('filter');
    const searchStatus = document.getElementById('searchStatus');
    const resetButton = document.getElementById('resetSearch');
    const table = document.getElementById('registrationsTable');
    const allRows = table ? Array.from(table.querySelectorAll('tbody tr')) : [];
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchValue = this.value.trim();
            
            // Show/hide reset button based on search value
            if (searchValue.length > 0) {
                resetButton.classList.remove('d-none');
                
                // Check word count and show status
                const words = searchValue.split(/\s+/).filter(word => word.length > 0);
                if (words.length >= 3) {
                    searchStatus.innerHTML = '<span class="text-info">Searching for 3+ words...</span>';
                } else {
                    searchStatus.innerHTML = `<span class="text-muted">Searching ${words.length} word${words.length !== 1 ? 's' : ''}...</span>`;
                }
            } else {
                resetButton.classList.add('d-none');
                searchStatus.innerHTML = '';
            }
            
            // Perform search immediately
            filterTable();
        });
    }
    
    if (filterSelect) {
        filterSelect.addEventListener('change', function() {
            searchStatus.innerHTML = '<span class="text-info">Filtering by status...</span>';
            filterTable();
        });
    }
    
    // Reset button functionality
    if (resetButton) {
        resetButton.addEventListener('click', function() {
            searchInput.value = '';
            filterSelect.value = 'all';
            resetButton.classList.add('d-none');
            searchStatus.innerHTML = '';
            filterTable();
        });
    }
    
    function filterTable() {
        const searchValue = searchInput.value.trim().toLowerCase();
        const filterValue = filterSelect.value;
        let visibleCount = 0;
        
        allRows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length === 0) return;
            
            // Get text content from searchable columns
            const name = cells[0].textContent.toLowerCase();
            const email = cells[1].textContent.toLowerCase();
            const phone = cells[2].textContent.toLowerCase();
            const program = cells[3].textContent.toLowerCase();
            const status = cells[4].textContent.toLowerCase();
            
            // Check search match
            const searchMatch = !searchValue || 
                name.includes(searchValue) || 
                email.includes(searchValue) || 
                phone.includes(searchValue) || 
                program.includes(searchValue);
            
            // Check filter match
            const filterMatch = filterValue === 'all' || status.includes(filterValue);
            
            // Show/hide row
            if (searchMatch && filterMatch) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        
        // Update status
        if (searchValue || filterValue !== 'all') {
            searchStatus.innerHTML = `<span class="text-success">Found ${visibleCount} result${visibleCount !== 1 ? 's' : ''}</span>`;
        } else {
            searchStatus.innerHTML = '';
        }
    }
    
    // Check initial search state
    if (searchInput && searchInput.value.trim().length > 0) {
        resetButton.classList.remove('d-none');
        filterTable();
    }
});

function viewRegistration(id) {
    fetch(`registrations.php?action=view&id=${id}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('registrationDetails').innerHTML = data.html;
            new bootstrap.Modal(document.getElementById('viewRegistrationModal')).show();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error loading registration details');
    });
}

function approveRegistration(id) {
    document.getElementById('approveRegistrationModal').querySelector('form').action = `?action=approve&id=${id}`;
    new bootstrap.Modal(document.getElementById('approveRegistrationModal')).show();
}

function rejectRegistration(id) {
    document.getElementById('rejectRegistrationModal').querySelector('form').action = `?action=reject&id=${id}`;
    new bootstrap.Modal(document.getElementById('rejectRegistrationModal')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
