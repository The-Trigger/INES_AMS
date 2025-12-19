<?php
// Start session and include required files for POST handling
session_start();
require_once '../../config/config.php';
require_once '../../classes/Database.php';
require_once '../../config/functions.php';

// Handle POST requests before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Initialize database
    $db = new Database();
    
    // Get current user from session
    $currentUser = [
        'id' => $_SESSION['user_id'] ?? null
    ];
    
    $action = sanitize($_POST['action'] ?? '');
    
    // Handle approve request
    if ($action === 'approve' && isset($_POST['request_id'])) {
        try {
            $requestId = (int)$_POST['request_id'];
            $approvedTime = sanitize($_POST['approved_time'] ?? '');
            $roomId = isset($_POST['room_id']) ? (int)$_POST['room_id'] : null;
            $approvalNotes = sanitize($_POST['approval_notes'] ?? '');
            
            if (!$approvedTime) {
                throw new Exception('Approved time is required');
            }
            
            $updateData = [
                'status' => 'approved',
                'approved_date' => date('Y-m-d'),
                'approved_time' => $approvedTime,
                'approved_by' => $currentUser['id'],
                'approval_notes' => $approvalNotes
            ];
            
            if ($roomId) {
                $updateData['room_id'] = $roomId;
            }
            
            if ($db->update('exam_requests', $updateData, 'id = ?', [$requestId])) {
                // Send notification to staff member
                $request = $db->fetchRow("SELECT * FROM exam_requests WHERE id = ?", [$requestId]);
                $db->insert('notifications', [
                    'user_id' => $request['requested_by'],
                    'title' => 'Exam Request Approved',
                    'message' => 'Your exam request has been approved and can now be published.',
                    'type' => 'success',
                    'read' => 0
                ]);
                
                $_SESSION['toast_message'] = 'Exam request approved successfully!';
                $_SESSION['toast_type'] = 'success';
            } else {
                throw new Exception('Failed to update exam request');
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: exam-requests.php');
        exit;
    }
    
    // Handle set exam fee
    elseif ($action === 'set_exam_fee' && isset($_POST['exam_request_id'])) {
        try {
            $examRequestId = (int)$_POST['exam_request_id'];
            $examFee = (float)$_POST['exam_fee'];
            
            if ($examFee < 0) {
                throw new Exception('Exam fee cannot be negative');
            }
            
            // Check if exam fee record exists
            $existingFee = $db->fetchRow("SELECT * FROM exam_fees WHERE exam_request_id = ?", [$examRequestId]);
            
            if ($existingFee) {
                // Update existing record
                $result = $db->update('exam_fees', [
                    'amount' => $examFee,
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $currentUser['id']
                ], 'exam_request_id = ?', [$examRequestId]);
            } else {
                // Insert new record
                $result = $db->insert('exam_fees', [
                    'exam_request_id' => $examRequestId,
                    'amount' => $examFee,
                    'fee_status' => 'not_setted',
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $currentUser['id']
                ]);
            }
            
            if ($result) {
                // Auto-update fee status based on amount
                if ($examFee > 0) {
                    $autoStatus = 'setted'; // Auto-set to setted when fee is set
                    $db->update('exam_fees', [
                        'fee_status' => $autoStatus,
                        'updated_at' => date('Y-m-d H:i:s'),
                        'updated_by' => $currentUser['id']
                    ], 'exam_request_id = ?', [$examRequestId]);
                } else {
                    // If fee is 0, set to not_setted
                    $db->update('exam_fees', [
                        'fee_status' => 'not_setted',
                        'updated_at' => date('Y-m-d H:i:s'),
                        'updated_by' => $currentUser['id']
                    ], 'exam_request_id = ?', [$examRequestId]);
                }
                
                // Send notification about fee setting
                $examRequest = $db->fetchRow("SELECT * FROM exam_requests WHERE id = ?", [$examRequestId]);
                $finalStatus = $examFee > 0 ? 'setted' : 'not_setted';
                $db->insert('notifications', [
                    'user_id' => $examRequest['requested_by'],
                    'title' => 'Exam Fee Set',
                    'message' => "A fee of {$examFee} RWF has been set for your exam. Status: {$finalStatus}",
                    'type' => 'info',
                    'read' => 0
                ]);
                
                $_SESSION['toast_message'] = "Exam fee set to {$examFee} RWF with status: {$finalStatus}!";
                $_SESSION['toast_type'] = 'success';
            } else {
                throw new Exception('Failed to save exam fee');
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: examinations.php');
        exit;
    }
    
    // Handle reject request
    if ($action === 'reject' && isset($_POST['request_id'])) {
        try {
            $requestId = (int)$_POST['request_id'];
            $rejectionNotes = sanitize($_POST['rejection_notes'] ?? '');
            
            if ($db->update('exam_requests', [
                'status' => 'rejected',
                'approval_notes' => $rejectionNotes,
                'approved_by' => $currentUser['id']
            ], 'id = ?', [$requestId])) {
                // Send notification to staff member
                $request = $db->fetchRow("SELECT * FROM exam_requests WHERE id = ?", [$requestId]);
                $db->insert('notifications', [
                    'user_id' => $request['requested_by'],
                    'title' => 'Exam Request Rejected',
                    'message' => 'Your exam request has been rejected. Please review the comments and resubmit.',
                    'type' => 'warning',
                    'read' => 0
                ]);
                
                $_SESSION['toast_message'] = 'Request rejected successfully';
                $_SESSION['toast_type'] = 'success';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: exam-requests.php');
        exit;
    }
}

// Now set up page for GET requests
$pageTitle = 'Exam Approval Requests';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Exam Requests', 'url' => 'exam-requests.php']
];

// Add custom CSS for exam requests page
$inlineCSS = "
    .badge-pending { background-color: #ffc107; color: #000; }
    .badge-approved { background-color: #28a745; }
    .badge-rejected { background-color: #dc3545; }
    .modal-header { background-color: #2c3e50; color: white; }
    .btn-action { font-size: 0.85rem; padding: 0.4rem 0.6rem; }
    
    /* Responsive Design */
    .dashboard-card {
        margin-bottom: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    @media (max-width: 768px) {
        .dashboard-card {
            margin: 10px 5px;
        }
        
        .card-header h3 {
            font-size: 1.1rem !important;
        }
        
        .table-responsive {
            font-size: 0.9rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .table {
            min-width: 900px; /* Increased to ensure all columns fit comfortably */
        }
        
        .table th, .table td {
            padding: 0.6rem 0.4rem;
            white-space: nowrap;
            vertical-align: middle;
        }
        
        .table th {
            font-weight: 600;
            background-color: #343a40;
            color: white;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .actions-column {
            min-width: 150px;
            white-space: nowrap;
        }
        
        .actions-column .btn {
            margin: 1px;
            min-width: 32px;
            min-height: 32px;
        }
        
        .d-flex {
            flex-direction: row;
            flex-wrap: wrap;
            gap: 2px;
            justify-content: center;
        }
        
        .modal-dialog {
            margin: 10px;
            max-width: 95%;
        }
        
        .modal-body {
            padding: 15px;
        }
        
        /* Badge styling */
        .badge {
            font-size: 0.8rem;
            padding: 0.35rem 0.55rem;
            white-space: nowrap;
        }
        
        /* DataTable adjustments */
        .dataTables_wrapper {
            font-size: 0.9rem;
        }
        
        .dataTables_length, .dataTables_filter {
            text-align: left;
            margin-bottom: 10px;
        }
        
        .dataTables_wrapper .dataTables_paginate {
            text-align: center;
            margin-top: 10px;
        }
        
        .dataTables_length select, .dataTables_filter input {
            font-size: 0.9rem;
            padding: 0.4rem;
        }
    }
    
    @media (max-width: 576px) {
        .dashboard-card {
            margin: 5px 2px;
        }
        
        .card-header h3 {
            font-size: 1rem !important;
        }
        
        .table-responsive {
            font-size: 0.85rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .table {
            min-width: 850px; /* Increased for better tablet viewing */
        }
        
        .table th, .table td {
            padding: 0.5rem 0.25rem;
            white-space: nowrap;
            vertical-align: middle;
        }
        
        .table th {
            font-weight: 600;
            background-color: #343a40;
            color: white;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .actions-column {
            min-width: 140px;
            white-space: nowrap;
        }
        
        .actions-column .btn {
            margin: 1px;
            min-width: 30px;
            min-height: 30px;
            font-size: 0.75rem;
            padding: 0.25rem 0.4rem;
        }
        
        .d-flex {
            flex-direction: row;
            flex-wrap: wrap;
            gap: 2px;
            justify-content: center;
        }
        
        .modal-dialog {
            margin: 5px;
            max-width: 98%;
        }
        
        .modal-header {
            padding: 10px 15px;
        }
        
        .modal-body {
            padding: 10px;
        }
        
        .modal-footer {
            padding: 10px;
            flex-direction: column;
            gap: 5px;
        }
        
        .modal-footer .btn {
            width: 100%;
            margin: 2px 0;
        }
        
        .btn-sm {
            font-size: 0.8rem;
            padding: 0.3rem 0.5rem;
        }
        
        .form-control, .form-select {
            font-size: 0.9rem;
        }
        
        .form-label {
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        /* Badge styling */
        .badge {
            font-size: 0.75rem;
            padding: 0.3rem 0.5rem;
            white-space: nowrap;
        }
        
        /* DataTable mobile adjustments */
        .dataTables_wrapper {
            font-size: 0.85rem;
        }
        
        .dataTables_length select, .dataTables_filter input {
            font-size: 0.9rem;
            padding: 0.3rem;
        }
    }
    
    @media (max-width: 480px) {
        .card-header h3 {
            font-size: 0.9rem !important;
        }
        
        .table-responsive {
            font-size: 0.8rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .table {
            min-width: 800px; /* Increased for better mobile viewing */
        }
        
        .table th, .table td {
            padding: 0.5rem 0.3rem;
            white-space: nowrap;
            vertical-align: middle;
        }
        
        .table th {
            font-weight: 600;
            background-color: #343a40;
            color: white;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .actions-column {
            min-width: 120px;
            white-space: nowrap;
        }
        
        .actions-column .btn {
            margin: 1px;
            min-width: 28px;
            min-height: 28px;
            font-size: 0.7rem;
            padding: 0.2rem 0.3rem;
        }
        
        .d-flex {
            flex-direction: row;
            flex-wrap: wrap;
            gap: 1px;
            justify-content: center;
        }
        
        .modal-dialog {
            margin: 5px;
            max-width: 98%;
        }
        
        .modal-header {
            padding: 8px 12px;
        }
        
        .modal-body {
            padding: 8px;
        }
        
        .modal-footer {
            padding: 8px;
            flex-direction: column;
            gap: 5px;
        }
        
        .modal-footer .btn {
            width: 100%;
            margin: 2px 0;
        }
        
        /* Badge styling for mobile */
        .badge {
            font-size: 0.7rem;
            padding: 0.25rem 0.4rem;
            white-space: nowrap;
        }
        
        /* Improve table readability */
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0,0,0,.02);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0,0,0,.07);
        }
        
        /* DataTable mobile adjustments */
        .dataTables_wrapper {
            font-size: 0.8rem;
        }
        
        .dataTables_length, .dataTables_filter {
            margin-bottom: 10px;
        }
        
        .dataTables_length select, .dataTables_filter input {
            font-size: 0.8rem;
            padding: 0.3rem;
        }
        
        .dataTables_paginate .paginate_button {
            padding: 0.3rem 0.5rem;
            font-size: 0.8rem;
            margin: 0 1px;
        }
    }
    
    /* Small mobile landscape */
    @media (max-height: 600px) and (orientation: landscape) {
        .modal-dialog {
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-body {
            max-height: 60vh;
            overflow-y: auto;
        }
    }
    
    /* Ensure modals work on touch devices */
    .modal {
        padding: 0 !important;
    }
    
    .modal-open {
        overflow: hidden;
    }
    
    /* DataTable responsive adjustments */
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        padding: 0.25rem 0.5rem;
        font-size: 0.85rem;
    }
    
    /* ALL COLUMNS VISIBLE ON ALL DEVICES */
    /* No column hiding - all data accessible with horizontal scrolling */
    
    /* Responsive column visibility - REMOVED TO SHOW ALL COLUMNS */
    /* All columns are now visible on all devices with horizontal scrolling */
";
    
// Now include header for GET requests only
require_once '../includes/header.php';

// Initialize database for GET requests
$db = new Database();

// Get user role to determine what to show
$userRole = strtolower($currentUser['role'] ?? '');

if (in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant'])) {
    // Finance users see published exams
    $pageTitle = 'Published Examinations';
    $requests = $db->fetchAll("
        SELECT 
            er.*,
            m.name as module_name,
            m.code as module_code,
            c.name as class_name,
            CONCAT(u1.first_name, ' ', u1.last_name) as requested_by_name,
            CONCAT(u2.first_name, ' ', u2.last_name) as approved_by_name,
            d.name as department_name,
            r.name as room_name,
            ef.amount as exam_fee,
            ef.fee_status
        FROM exam_requests er
        LEFT JOIN modules m ON er.module_id = m.id
        LEFT JOIN classes c ON er.class_id = c.id
        LEFT JOIN users u1 ON er.requested_by = u1.id
        LEFT JOIN users u2 ON er.approved_by = u2.id
        LEFT JOIN departments d ON er.department_id = d.id
        LEFT JOIN rooms r ON er.room_id = r.id
        LEFT JOIN exam_fees ef ON er.id = ef.exam_request_id
        WHERE er.status = 'published'
        ORDER BY er.approved_date DESC
    ");
} else {
    // Other users see exam requests (existing functionality)
    $pageTitle = 'Exam Request Approvals';
    $requests = $db->fetchAll("
        SELECT 
            er.*,
            m.name as module_name,
            m.code as module_code,
            c.name as class_name,
            CONCAT(u1.first_name, ' ', u1.last_name) as requested_by_name,
            CONCAT(u2.first_name, ' ', u2.last_name) as approved_by_name,
            d.name as department_name,
            r.name as room_name
        FROM exam_requests er
        LEFT JOIN modules m ON er.module_id = m.id
        LEFT JOIN classes c ON er.class_id = c.id
        LEFT JOIN users u1 ON er.requested_by = u1.id
        LEFT JOIN users u2 ON er.approved_by = u2.id
        LEFT JOIN departments d ON er.department_id = d.id
        LEFT JOIN rooms r ON er.room_id = r.id
        WHERE er.status IN ('pending', 'approved', 'rejected')
        ORDER BY er.created_at DESC
    ");
}

// Get all rooms for dropdown
$rooms = $db->fetchAll("SELECT id, name, capacity FROM rooms ORDER BY name");
?>
<div class='dashboard-card'>
    <div class='card-header'>
        <h3><i class='fas fa-clipboard-check'></i> <?php echo $pageTitle; ?></h3>
        <?php if (in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant'])): ?>
        <button type="button" class="btn btn-sm btn-primary float-end" data-bs-toggle="modal" data-bs-target="#feeSettingsModal">
            <i class="fas fa-money-bill"></i> Fee Settings
        </button>
        <?php endif; ?>
    </div>
    <div class='card-content'>
                        <?php if (isset($_SESSION['toast_message'])): ?>
                            <div class="alert alert-<?php echo $_SESSION['toast_type']; ?> alert-dismissible fade show">
                                <?php echo $_SESSION['toast_message']; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['toast_message'], $_SESSION['toast_type']); ?>
                        <?php endif; ?>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="requestsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Department</th>
                                        <th>Module</th>
                                        <th>Class</th>
                                        <th>Exam Date</th>
                                        <th>Duration (mins)</th>
                                        <?php if (in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant'])): ?>
                                        <th>Exam Fee</th>
                                        <th>Fee Status</th>
                                        <?php else: ?>
                                        <th>Requested By</th>
                                        <th>Preferred Date</th>
                                        <?php endif; ?>
                                        <th>Status</th>
                                        <th class="actions-column">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($requests)): ?>
                                        <tr>
                                            <td colspan="<?php echo in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant']) ? '8' : '8'; ?>" class="text-center text-muted">
                                                <?php echo in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant']) ? 'No published exams found' : 'No exam requests found'; ?>
                                            </td>
                                        </tr>
                                    <?php else: foreach ($requests as $req): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($req['department_name']); ?></td>
                                            <td>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($req['module_code']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($req['module_name']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($req['class_name']); ?></td>
                                            <?php if (in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant'])): ?>
                                            <td>
                                                <div class="fw-semibold"><?php echo date('d/m/Y', strtotime($req['approved_date'])); ?></div>
                                                <small class="text-muted"><?php echo date('l', strtotime($req['approved_date'])); ?></small>
                                            </td>
                                            <?php else: ?>
                                            <td><?php echo htmlspecialchars($req['requested_by_name']); ?></td>
                                            <td>
                                                <div class="fw-semibold"><?php echo date('d/m/Y', strtotime($req['preferred_date'])); ?></div>
                                                <small class="text-muted"><?php echo date('l', strtotime($req['preferred_date'])); ?></small>
                                            </td>
                                            <?php endif; ?>
                                            <td><?php echo htmlspecialchars($req['duration_minutes']); ?></td>
                                            <?php if (in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant'])): ?>
                                            <td>
                                                <span class="fw-bold text-success"><?php echo number_format($req['exam_fee'] ?? 0, 2); ?> RWF</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo ($req['fee_status'] ?? 'not_setted') === 'setted' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($req['fee_status'] ?? 'Not Setted'); ?>
                                                </span>
                                            </td>
                                            <?php endif; ?>
                                            <td>
                                                <span class="badge bg-<?php echo $req['status'] === 'pending' ? 'warning' : ($req['status'] === 'approved' ? 'success' : ($req['status'] === 'published' ? 'info' : 'danger')); ?>">
                                                    <?php echo ucfirst($req['status']); ?>
                                                </span>
                                            </td>
                                            <td class="actions-column">
                                                <div class="d-flex gap-1 flex-wrap">
                                                    <button class="btn btn-sm btn-outline-info" 
                                                        onclick="viewDetails(<?php echo $req['id']; ?>)"
                                                        title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if (in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant'])): ?>
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="setExamFee(<?php echo $req['id']; ?>)"
                                                        title="Set Exam Fee">
                                                        <i class="fas fa-money-bill"></i>
                                                    </button>
                                                    <?php else: ?>
                                                    <?php if ($req['status'] === 'pending'): ?>
                                                        <button class="btn btn-sm btn-outline-success" 
                                                            onclick="approveModal(<?php echo $req['id']; ?>, '<?php echo date('Y-m-d', strtotime($req['preferred_date'])); ?>')"
                                                            title="Approve">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="rejectModal(<?php echo $req['id']; ?>)"
                                                            title="Reject">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php elseif ($req['status'] === 'rejected'): ?>
                                                        <button class="btn btn-sm btn-outline-warning" 
                                                            onclick="approveModal(<?php echo $req['id']; ?>, '<?php echo date('Y-m-d', strtotime($req['preferred_date'])); ?>')"
                                                            title="Reconsider">
                                                            <i class="fas fa-redo"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Exam Request Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <!-- Loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>
    
                    <!-- Approval Modal -->
    <div class="modal fade" id="approveModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Approve Exam Request</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="request_id" id="approveRequestId">
                        <input type="hidden" id="approvedDate" name="approved_date">
                        
                        <div class="alert alert-info">
                            <small><strong>Request Details:</strong> Module: <span id="detailModule"></span> | Class: <span id="detailClass"></span> | Date: <span id="detailDate"></span></small>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="approvedDate2" class="form-label">Exam Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="approvedDate2" required>
                                    <small class="form-text text-muted">Change date if needed (optional)</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="approvedTime" class="form-label">Scheduled Time <span class="text-danger">*</span></label>
                                    <input type="time" class="form-control" id="approvedTime" name="approved_time" required>
                                    <small class="form-text text-muted">Time slot for the exam</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="roomSelect" class="form-label">Assigned Room</label>
                            <div class="input-group">
                                <select class="form-select" id="roomSelect" name="room_id">
                                    <option value="">-- Loading Available Rooms... --</option>
                                </select>
                                <button class="btn btn-outline-secondary" type="button" id="checkRoomsBtn" title="Check availability for selected time">
                                    <i class="fas fa-sync"></i> Check
                                </button>
                            </div>
                            <small class="form-text text-muted">Select an available room or leave empty for later assignment</small>
                        </div>
                        
                        <div id="roomAvailabilityInfo" class="alert alert-light d-none">
                            <small><strong>Availability:</strong> <span id="availabilityText"></span></small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="approvalNotes" class="form-label">Approval Notes</label>
                            <textarea class="form-control" id="approvalNotes" name="approval_notes" rows="3" placeholder="Add any notes for the department..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check"></i> Approve Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>    <!-- Rejection Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Reject Exam Request</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="request_id" id="rejectRequestId">
                        
                        <div class="mb-3">
                            <label for="rejectionNotes" class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="rejectionNotes" name="rejection_notes" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        $(document).ready(function() {
            $('#requestsTable').DataTable({
                order: [[4, 'desc']],
                pageLength: 10,
                responsive: false,
                autoWidth: false,
                language: {
                    emptyTable: 'No exam requests found'
                },
                columnDefs: [
                    {
                        targets: [7],
                        orderable: false,
                        className: 'actions-column'
                    }
                ]
            });
            
            // Handle room check button and time change
            $('#checkRoomsBtn, #approvedTime, #approvedDate2').on('click change', function() {
                checkAvailableRooms();
            });
        });
        
        function viewDetails(requestId) {
            $.ajax({
                url: '../../api/get_exam_request.php',
                method: 'GET',
                data: { id: requestId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let req = response.data;
                        let html = `
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Department:</strong> ${req.department_name || 'N/A'}</p>
                                    <p><strong>Module:</strong> ${req.module_code} - ${req.module_name}</p>
                                    <p><strong>Class:</strong> ${req.class_name}</p>
                                    <p><strong>Exam Type:</strong> ${req.exam_type || 'N/A'}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Requested By:</strong> ${req.requested_by_name}</p>
                                    <p><strong>Preferred Date:</strong> ${new Date(req.preferred_date).toLocaleDateString()}</p>
                                    <p><strong>Duration:</strong> ${req.duration_minutes} minutes</p>
                                    <p><strong>Total Marks:</strong> ${req.total_marks || 'N/A'}</p>
                                </div>
                            </div>
                        `;
                        
                        // Add exam fee information for finance users
                        <?php if (in_array($userRole, ['finance', 'finance_secretary', 'finance_assistant'])): ?>
                        html += `
                            <hr>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Exam Fee:</strong> 
                                        <span class="fw-bold text-success">${req.exam_fee ? parseFloat(req.exam_fee).toFixed(2) + ' RWF' : 'Not Set'}</span>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Fee Status:</strong> 
                                        <span class="badge bg-${(req.fee_status ?? 'not_setted') === 'setted' ? 'success' : 'warning'}">
                                            ${req.fee_status ? req.fee_status.charAt(0).toUpperCase() + req.fee_status.slice(1) : 'Not Setted'}
                                        </span>
                                    </p>
                                </div>
                            </div>
                        `;
                        <?php endif; ?>
                        
                        html += `
                            <hr>
                            <p><strong>Instructions:</strong></p>
                            <p>${req.instructions || 'No instructions provided'}</p>
                        `;
                        $('#detailsContent').html(html);
                        new bootstrap.Modal(document.getElementById('detailsModal')).show();
                    } else {
                        alert('Error loading request details: ' + (response.message || 'Unknown error'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    alert('Error loading request details. Please try again.');
                }
            });
        }
        
        function approveModal(requestId, preferredDate) {
            $('#approveRequestId').val(requestId);
            $('#approvedDate').val(preferredDate);
            $('#approvedDate2').val(preferredDate);
            $('#approvedTime').val('09:00');
            $('#approvalNotes').val('');
            
            // Load request details
            $.ajax({
                url: '../../api/get_exam_request.php',
                method: 'GET',
                data: { id: requestId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let req = response.data;
                        $('#detailModule').text(req.module_code + ' - ' + req.module_name);
                        $('#detailClass').text(req.class_name);
                        $('#detailDate').text(new Date(req.preferred_date).toLocaleDateString());
                    } else {
                        console.error('Error loading request details:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                }
            });
            
            // Add event listeners for date/time changes
            $('#approvedDate2, #approvedTime').off('change').on('change', function() {
                checkAvailableRooms();
            });
            
            // Add event listener to check button
            $('#checkRoomsBtn').off('click').on('click', function() {
                checkAvailableRooms();
            });
            
            // Load rooms after a short delay to ensure date/time are set
            setTimeout(function() {
                checkAvailableRooms();
            }, 100);
            
            new bootstrap.Modal(document.getElementById('approveModal')).show();
        }
        
        function checkAvailableRooms() {
            const date = $('#approvedDate2').val();
            const time = $('#approvedTime').val();
            
            if (!date || !time) {
                $('#roomSelect').html('<option value="">-- Select date and time first --</option>');
                return;
            }
            
            // Convert time to start_time and end_time (assuming 2-hour exam duration)
            const [hours, minutes] = time.split(':');
            const startHour = parseInt(hours);
            const endHour = startHour + 2;
            const endTime = `${endHour.toString().padStart(2, '0')}:${minutes}`;
            
            // Get day of week from date
            const dateObj = new Date(date + 'T00:00:00');
            const dayOfWeek = dateObj.toLocaleDateString('en-US', { weekday: 'long' }).toLowerCase();
            
            console.log('Checking rooms for:', {
                date: date,
                time: time,
                start_time: time,
                end_time: endTime,
                day_of_week: dayOfWeek
            });
            
            $.ajax({
                url: '../../api/get_available_rooms.php',
                method: 'GET',
                data: {
                    start_date: date,
                    end_date: date,
                    start_time: time,
                    end_time: endTime,
                    days: dayOfWeek
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Room API Response:', response);
                    let html = '<option value="">-- No Room Assignment (Optional) --</option>';
                    
                    if (response.success && response.rooms && response.rooms.length > 0) {
                        response.rooms.forEach(function(room) {
                            html += `<option value="${room.id}">${room.name} (Capacity: ${room.capacity})</option>`;
                        });
                        $('#roomAvailabilityInfo').find('#availabilityText').text(`${response.rooms.length} room(s) available`);
                        $('#roomAvailabilityInfo').removeClass('d-none');
                    } else {
                        $('#roomAvailabilityInfo').find('#availabilityText').text('No rooms available at this time. Room assignment is optional.');
                        $('#roomAvailabilityInfo').removeClass('d-none');
                    }
                    
                    $('#roomSelect').html(html);
                },
                error: function(xhr, status, error) {
                    console.error('Room API Error:', error);
                    console.error('Response:', xhr.responseText);
                    
                    // Fallback: load all rooms if availability check fails
                    $.ajax({
                        url: '../../api/get_all_rooms.php',
                        method: 'GET',
                        dataType: 'json',
                        success: function(response) {
                            let html = '<option value="">-- No Room Assignment (Optional) --</option>';
                            
                            if (response.success && response.rooms && response.rooms.length > 0) {
                                response.rooms.forEach(function(room) {
                                    html += `<option value="${room.id}">${room.name} (Capacity: ${room.capacity})</option>`;
                                });
                                $('#roomAvailabilityInfo').find('#availabilityText').text(`${response.rooms.length} room(s) available - Showing all rooms (availability check failed)`);
                                $('#roomAvailabilityInfo').removeClass('d-none');
                            } else {
                                $('#roomAvailabilityInfo').find('#availabilityText').text('No rooms found in database.');
                                $('#roomAvailabilityInfo').removeClass('d-none');
                            }
                            
                            $('#roomSelect').html(html);
                        },
                        error: function() {
                            $('#roomSelect').html('<option value="">-- Error loading rooms --</option>');
                            $('#roomAvailabilityInfo').find('#availabilityText').text('Error loading rooms. Please try again.');
                            $('#roomAvailabilityInfo').removeClass('d-none');
                        }
                    });
                }
            });
        }
        
        function rejectModal(requestId) {
            $('#rejectRequestId').val(requestId);
            $('#rejectionNotes').val('');
            new bootstrap.Modal(document.getElementById('rejectModal')).show();
        }
        
        function setExamFee(examRequestId) {
            // Load exam details with fee information
            $.ajax({
                url: '../../api/get_exam_request.php',
                method: 'GET',
                data: { id: examRequestId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let req = response.data;
                        $('#feeExamRequestId').val(examRequestId);
                        $('#feeExamDetails').text(`${req.module_code} - ${req.module_name} | ${req.class_name}`);
                        
                        // Fetch current fee amount (if exists)
                        $.ajax({
                            url: '../../api/get_exam_fee.php',
                            method: 'GET',
                            data: { exam_request_id: examRequestId },
                            dataType: 'json',
                            success: function(feeResponse) {
                                if (feeResponse.success && feeResponse.data) {
                                    // Set existing fee amount
                                    $('#examFeeAmount').val(feeResponse.data.amount || 0);
                                } else {
                                    // No fee exists, set to 0
                                    $('#examFeeAmount').val(0);
                                }
                                new bootstrap.Modal(document.getElementById('feeSettingsModal')).show();
                            },
                            error: function(xhr, status, error) {
                                console.error('Fee API Error:', error);
                                // Still show modal with default value
                                $('#examFeeAmount').val(0);
                                new bootstrap.Modal(document.getElementById('feeSettingsModal')).show();
                            }
                        });
                    } else {
                        alert('Error loading exam details: ' + (response.message || 'Unknown error'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    alert('Error loading exam details. Please try again.');
                }
            });
        }
    </script>
    
    <!-- Fee Settings Modal -->
    <div class="modal fade" id="feeSettingsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Set Exam Fee</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="set_exam_fee">
                        <input type="hidden" name="exam_request_id" id="feeExamRequestId">
                        
                        <div class="alert alert-info">
                            <small><strong>Exam Details:</strong> <span id="feeExamDetails"></span></small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="examFeeAmount" class="form-label">Exam Fee Amount (RWF) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="examFeeAmount" name="exam_fee" min="0" step="100" required>
                            <small class="form-text text-muted">Enter the required fee for this examination</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Set Fee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
<?php include '../includes/footer.php'; ?>
