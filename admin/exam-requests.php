<?php
session_start();
require '../config/config.php';
require '../classes/Database.php';
require '../classes/Auth.php';
require '../classes/RoleAccess.php';

$db = new Database();
$auth = new Auth();
$roleAccess = new RoleAccess($db);

// Verify user is admin/examiner
if (!$auth->isAuthenticated() || ($_SESSION['user_type'] !== 'admin' && $_SESSION['user_type'] !== 'examiner')) {
    header('Location: ../login.php');
    exit;
}

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
                'approved_by' => $_SESSION['user_id'],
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
                    'type' => 'exam_approved',
                    'status' => 'unread'
                ]);
                
                $_SESSION['toast_message'] = 'Request approved successfully';
                $_SESSION['toast_type'] = 'success';
            }
        } catch (Exception $e) {
            $_SESSION['toast_message'] = 'Error: ' . $e->getMessage();
            $_SESSION['toast_type'] = 'error';
        }
        header('Location: exam-requests.php');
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
                'approved_by' => $_SESSION['user_id']
            ], 'id = ?', [$requestId])) {
                // Send notification to staff member
                $request = $db->fetchRow("SELECT * FROM exam_requests WHERE id = ?", [$requestId]);
                $db->insert('notifications', [
                    'user_id' => $request['requested_by'],
                    'title' => 'Exam Request Rejected',
                    'message' => 'Your exam request has been rejected. Please review the comments and resubmit.',
                    'type' => 'exam_rejected',
                    'status' => 'unread'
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

// Get pending requests with related data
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

// Get all rooms for dropdown
$rooms = $db->fetchAll("SELECT id, name, capacity FROM rooms ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Approval Requests - Admin</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-approved { background-color: #28a745; }
        .badge-rejected { background-color: #dc3545; }
        .modal-header { background-color: #2c3e50; color: white; }
        .btn-action { font-size: 0.85rem; padding: 0.4rem 0.6rem; }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-clipboard-list"></i> Exam Request Approvals</h4>
                    </div>
                    <div class="card-body">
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
                                        <th>Requested By</th>
                                        <th>Preferred Date</th>
                                        <th>Duration (mins)</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($requests as $req): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($req['department_name']); ?></td>
                                            <td><?php echo htmlspecialchars($req['module_code'] . ' - ' . $req['module_name']); ?></td>
                                            <td><?php echo htmlspecialchars($req['class_name']); ?></td>
                                            <td><?php echo htmlspecialchars($req['requested_by_name']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($req['preferred_date'])); ?></td>
                                            <td><?php echo $req['duration_minutes']; ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo strtolower($req['status']); ?>">
                                                    <?php echo ucfirst($req['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-info btn-action" 
                                                    onclick="viewDetails(<?php echo $req['id']; ?>)"
                                                    title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($req['status'] === 'pending'): ?>
                                                    <button class="btn btn-sm btn-success btn-action"
                                                        onclick="approveModal(<?php echo $req['id']; ?>, '<?php echo date('Y-m-d', strtotime($req['preferred_date'])); ?>')"
                                                        title="Approve">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger btn-action"
                                                        onclick="rejectModal(<?php echo $req['id']; ?>)"
                                                        title="Reject">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php elseif ($req['status'] === 'rejected'): ?>
                                                    <button class="btn btn-sm btn-warning btn-action"
                                                        onclick="approveModal(<?php echo $req['id']; ?>, '<?php echo date('Y-m-d', strtotime($req['preferred_date'])); ?>')"
                                                        title="Reconsider">
                                                        <i class="fas fa-redo"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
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
    
    <script src="../assets/js/jquery-3.6.0.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#requestsTable').DataTable({
                order: [[4, 'desc']],
                pageLength: 10,
                language: {
                    emptyTable: 'No exam requests found'
                }
            });
            
            // Handle room check button and time change
            $('#checkRoomsBtn, #approvedTime').on('click change', function() {
                checkAvailableRooms();
            });
        });
        
        function viewDetails(requestId) {
            $.ajax({
                url: 'api/get_exam_request.php',
                method: 'GET',
                data: { id: requestId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let req = response.data;
                        let html = `
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Department:</strong> ${req.department_name}</p>
                                    <p><strong>Module:</strong> ${req.module_code} - ${req.module_name}</p>
                                    <p><strong>Class:</strong> ${req.class_name}</p>
                                    <p><strong>Exam Type:</strong> ${req.exam_type}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Requested By:</strong> ${req.requested_by_name}</p>
                                    <p><strong>Preferred Date:</strong> ${new Date(req.preferred_date).toLocaleDateString()}</p>
                                    <p><strong>Duration:</strong> ${req.duration_minutes} minutes</p>
                                    <p><strong>Total Marks:</strong> ${req.total_marks}</p>
                                </div>
                            </div>
                            <hr>
                            <p><strong>Instructions:</strong></p>
                            <p>${req.instructions || 'No instructions provided'}</p>
                        `;
                        $('#detailsContent').html(html);
                        new bootstrap.Modal(document.getElementById('detailsModal')).show();
                    }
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
                url: 'api/get_exam_request.php',
                method: 'GET',
                data: { id: requestId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let req = response.data;
                        $('#detailModule').text(req.module_code + ' - ' + req.module_name);
                        $('#detailClass').text(req.class_name);
                        $('#detailDate').text(new Date(req.preferred_date).toLocaleDateString());
                    }
                }
            });
            
            checkAvailableRooms();
            new bootstrap.Modal(document.getElementById('approveModal')).show();
        }
        
        function checkAvailableRooms() {
            const date = $('#approvedDate2').val();
            const time = $('#approvedTime').val();
            
            if (!date || !time) {
                $('#roomSelect').html('<option value="">-- Select date and time first --</option>');
                return;
            }
            
            $.ajax({
                url: '../api/get_available_rooms.php',
                method: 'GET',
                data: {
                    start_date: date,
                    end_date: date,
                    time_slot: time
                },
                dataType: 'json',
                success: function(response) {
                    let html = '<option value="">-- No Room Assignment (Optional) --</option>';
                    
                    if (response.success && response.rooms.length > 0) {
                        response.rooms.forEach(function(room) {
                            html += `<option value="${room.id}">${room.name} (Capacity: ${room.capacity})</option>`;
                        });
                        $('#availabilityInfo').find('#availabilityText').text(`${response.rooms.length} room(s) available`);
                        $('#roomAvailabilityInfo').removeClass('d-none');
                    } else {
                        $('#availabilityInfo').find('#availabilityText').text('No rooms available at this time. Room assignment is optional.');
                        $('#roomAvailabilityInfo').removeClass('d-none');
                    }
                    
                    $('#roomSelect').html(html);
                },
                error: function() {
                    $('#roomSelect').html('<option value="">-- Error loading rooms --</option>');
                }
            });
        }
        
        function rejectModal(requestId) {
            $('#rejectRequestId').val(requestId);
            $('#rejectionNotes').val('');
            new bootstrap.Modal(document.getElementById('rejectModal')).show();
        }
    </script>
</body>
</html>
