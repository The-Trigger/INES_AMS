<?php
define('ADMIN_ACCESS', true);
$pageTitle = 'Attendance Management';
$pageSubtitle = 'Track and manage attendance records';

require_once 'includes/header.php';

$db = new Database();
$tab = $_GET['tab'] ?? 'student';
$action = $_GET['action'] ?? 'list';
$recordId = $_GET['id'] ?? null;
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    try {
        if ($action === 'change_status' && $recordId) {
            $newStatus = sanitize($_POST['status']);
            $reason = sanitize($_POST['reason']);
            
            $updateData = [
                'status' => $newStatus
            ];
            
            if ($reason) {
                $updateData['notes'] = $reason;
            }
            
            $table = $tab === 'student' ? 'attendance_logs' : ($tab === 'exam' ? 'exam_attendance' : 'staff_attendance');
            
            if ($db->update($table, $updateData, 'id = ?', [$recordId])) {
                $message = 'Attendance status updated successfully';
                $messageType = 'success';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get attendance data based on tab
$attendanceData = [];
$stats = [];
$filters = [];

try {
    if ($tab === 'student') {
        // Student attendance
        $attendanceData = $db->fetchAll("
            SELECT al.*, 
                   CONCAT(u.first_name, ' ', u.last_name) as student_name,
                   s.registration_number,
                   c.name as class_name,
                   m.name as module_name,
                   m.code as module_code,
                   r.name as room_name,
                   CASE 
                       WHEN al.check_in_time IS NOT NULL AND al.check_out_time IS NOT NULL THEN 
                           TIMESTAMPDIFF(MINUTE, al.check_in_time, al.check_out_time)
                       ELSE NULL
                   END as duration_minutes
            FROM attendance_logs al
            JOIN students s ON al.user_id = s.user_id
            JOIN users u ON s.user_id = u.id
            LEFT JOIN classes c ON al.class_id = c.id
            LEFT JOIN modules m ON al.module_id = m.id
            LEFT JOIN rooms r ON al.room_id = r.id
            WHERE DATE(al.check_in_time) = CURDATE()
            ORDER BY al.check_in_time DESC
            LIMIT 100
        ");
        
        $stats = [
            'total' => $db->count('attendance_logs', 'DATE(check_in_time) = CURDATE()'),
            'present' => $db->count('attendance_logs', 'DATE(check_in_time) = CURDATE() AND status = ?', ['present']),
            'late' => $db->count('attendance_logs', 'DATE(check_in_time) = CURDATE() AND status = ?', ['late']),
            'partial' => $db->count('attendance_logs', 'DATE(check_in_time) = CURDATE() AND status = ?', ['partial']),
            'absent' => $db->count('attendance_logs', 'DATE(check_in_time) = CURDATE() AND status = ?', ['absent']),
            'date' => date('Y-m-d')
        ];
        
    } elseif ($tab === 'exam') {
        // Exam attendance
        $attendanceData = $db->fetchAll("
            SELECT ea.*, 
                   e.name as exam_name,
                   m.name as module_name,
                   c.name as class_name,
                   r.name as room_name,
                   CONCAT(t1.first_name, ' ', t1.last_name) as invigilator1,
                   CONCAT(t2.first_name, ' ', t2.last_name) as invigilator2,
                   CONCAT(t3.first_name, ' ', t3.last_name) as invigilator3
            FROM exam_attendance ea
            JOIN exams e ON ea.exam_id = e.id
            LEFT JOIN modules m ON e.module_id = m.id
            LEFT JOIN classes c ON ea.class_id = c.id
            LEFT JOIN rooms r ON ea.room_id = r.id
            LEFT JOIN lecturers t1 ON ea.invigilator1_id = t1.id
            LEFT JOIN lecturers t2 ON ea.invigilator2_id = t2.id
            LEFT JOIN lecturers t3 ON ea.invigilator3_id = t3.id
            WHERE DATE(ea.exam_date) >= CURDATE() - INTERVAL 7 DAY
            ORDER BY ea.exam_date DESC, ea.start_time DESC
        ");
        
        $stats = [
            'total' => $db->count('exam_attendance', 'DATE(exam_date) >= CURDATE() - INTERVAL 7 DAY'),
            'present' => $db->count('exam_attendance', 'DATE(exam_date) >= CURDATE() - INTERVAL 7 DAY AND status = ?', ['present']),
            'late' => $db->count('exam_attendance', 'DATE(exam_date) >= CURDATE() - INTERVAL 7 DAY AND status = ?', ['late']),
            'partial' => $db->count('exam_attendance', 'DATE(exam_date) >= CURDATE() - INTERVAL 7 DAY AND status = ?', ['partial']),
            'absent' => $db->count('exam_attendance', 'DATE(exam_date) >= CURDATE() - INTERVAL 7 DAY AND status = ?', ['absent']),
            'date' => 'Last 7 days'
        ];
        
    } else {
        // Staff attendance
        $attendanceData = $db->fetchAll("
            SELECT sa.*, 
                   CONCAT(s.first_name, ' ', s.last_name) as staff_name,
                   s.employee_id,
                   d.name as department_name,
                   CASE 
                       WHEN sa.check_in_time IS NOT NULL AND sa.check_out_time IS NOT NULL THEN 
                           TIMESTAMPDIFF(MINUTE, sa.check_in_time, sa.check_out_time) / 60.0
                       ELSE NULL
                   END as hours_worked
            FROM staff_attendance sa
            JOIN staff s ON sa.staff_id = s.id
            LEFT JOIN departments d ON s.department_id = d.id
            WHERE DATE(sa.check_in_time) = CURDATE()
            ORDER BY sa.check_in_time DESC
        ");
        
        $stats = [
            'total' => $db->count('staff_attendance', 'DATE(check_in_time) = CURDATE()'),
            'present' => $db->count('staff_attendance', 'DATE(check_in_time) = CURDATE() AND status = ?', ['present']),
            'late' => $db->count('staff_attendance', 'DATE(check_in_time) = CURDATE() AND status = ?', ['late']),
            'partial' => $db->count('staff_attendance', 'DATE(check_in_time) = CURDATE() AND status = ?', ['partial']),
            'absent' => $db->count('staff_attendance', 'DATE(check_in_time) = CURDATE() AND status = ?', ['absent']),
            'date' => date('Y-m-d')
        ];
    }
} catch (Exception $e) {
    $attendanceData = [];
    $stats = ['total' => 0, 'present' => 0, 'late' => 0, 'partial' => 0, 'absent' => 0, 'date' => date('Y-m-d')];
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
            <a href="?tab=student" class="btn btn-<?php echo $tab === 'student' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-user-graduate"></i> Class Attendance
            </a>
            <a href="?tab=exam" class="btn btn-<?php echo $tab === 'exam' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-file-alt"></i> Examination
            </a>
            <a href="?tab=staff" class="btn btn-<?php echo $tab === 'staff' ? 'primary' : 'outline-primary'; ?>">
                <i class="fas fa-users-cog"></i> Staff Attendance
            </a>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-users"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format((int)($stats['total'] ?? 0)); ?></div>
            <div class="stats-card-label">Total</div>
        </div>
    </div>
    
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format((int)($stats['present'] ?? 0)); ?></div>
            <div class="stats-card-label">Present</div>
        </div>
    </div>
    
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format((int)($stats['late'] ?? 0)); ?></div>
            <div class="stats-card-label">Late</div>
        </div>
    </div>
    
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="stats-card yellow">
            <div class="stats-card-icon yellow">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format((int)($stats['partial'] ?? 0)); ?></div>
            <div class="stats-card-label">Partial</div>
        </div>
    </div>
    
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="stats-card red">
            <div class="stats-card-icon red">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stats-card-number"><?php echo number_format((int)($stats['absent'] ?? 0)); ?></div>
            <div class="stats-card-label">Absent</div>
        </div>
    </div>
    
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="stats-card green">
            <div class="stats-card-icon green">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stats-card-number" style="font-size: 1rem;">
                <?php echo htmlspecialchars($stats['date']); ?>
            </div>
            <div class="stats-card-label">Date/Period</div>
        </div>
    </div>
</div>

<!-- Attendance Records -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-<?php echo $tab === 'student' ? 'user-graduate' : ($tab === 'exam' ? 'file-alt' : 'users-cog'); ?> text-primary"></i>
            <?php echo ucfirst($tab); ?> Attendance Records
        </h5>
        <div class="d-flex gap-2">
            <div class="input-group" style="width: 300px;">
                <input type="text" class="form-control" id="searchInput" placeholder="Search records...">
                <button class="btn btn-outline-secondary" type="button">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#" onclick="filterRecords('all')">All Records</a></li>
                    <li><a class="dropdown-item" href="#" onclick="filterRecords('present')">Present Only</a></li>
                    <li><a class="dropdown-item" href="#" onclick="filterRecords('late')">Late Only</a></li>
                    <li><a class="dropdown-item" href="#" onclick="filterRecords('absent')">Absent Only</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($attendanceData)): ?>
            <div class="text-center py-5">
                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                <h5>No Attendance Records</h5>
                <p class="text-muted">No attendance records found for the selected criteria.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="attendanceTable">
                    <thead>
                        <tr>
                            <?php if ($tab === 'student'): ?>
                                <th>Student Info</th>
                                <th>Class/Module</th>
                                <th>Time In/Out</th>
                                <th>Duration</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Threshold</th>
                                <th>Actions</th>
                            <?php elseif ($tab === 'exam'): ?>
                                <th>Exam Info</th>
                                <th>Module/Class</th>
                                <th>Room</th>
                                <th>Date/Time</th>
                                <th>Invigilators</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Actions</th>
                            <?php else: ?>
                                <th>Staff Info</th>
                                <th>Department</th>
                                <th>Time In/Out</th>
                                <th>Hours</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendanceData as $record): ?>
                        <tr data-status="<?php echo $record['status']; ?>">
                            <?php if ($tab === 'student'): ?>
                                <td>
                                    <div class="student-info">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($record['student_name']); ?></h6>
                                        <small class="text-muted">Reg: <?php echo htmlspecialchars($record['registration_number']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="class-module-info">
                                        <strong><?php echo htmlspecialchars($record['class_name'] ?? 'N/A'); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($record['module_name'] ?? 'N/A'); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="time-info">
                                        <small>
                                            <strong>In:</strong> <?php echo $record['check_in_time'] ? date('H:i', strtotime($record['check_in_time'])) : 'N/A'; ?><br>
                                            <strong>Out:</strong> <?php echo $record['check_out_time'] ? date('H:i', strtotime($record['check_out_time'])) : 'N/A'; ?>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($record['duration_minutes']): ?>
                                        <span class="badge badge-info">
                                            <?php echo floor($record['duration_minutes'] / 60) . 'h ' . ($record['duration_minutes'] % 60) . 'm'; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php elseif ($tab === 'exam'): ?>
                                <td>
                                    <div class="exam-info">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($record['exam_name']); ?></h6>
                                    </div>
                                </td>
                                <td>
                                    <div class="module-class-info">
                                        <strong><?php echo htmlspecialchars($record['module_name'] ?? 'N/A'); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($record['class_name'] ?? 'N/A'); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-warning"><?php echo htmlspecialchars($record['room_name'] ?? 'N/A'); ?></span>
                                </td>
                                <td>
                                    <div class="datetime-info">
                                        <small>
                                            <strong><?php echo date('M j, Y', strtotime($record['exam_date'])); ?></strong><br>
                                            <?php echo date('H:i', strtotime($record['start_time'])); ?> - <?php echo date('H:i', strtotime($record['end_time'])); ?>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <div class="invigilators-info">
                                        <small>
                                            <?php if ($record['invigilator1']): ?>
                                                <?php echo htmlspecialchars($record['invigilator1']); ?><br>
                                            <?php endif; ?>
                                            <?php if ($record['invigilator2']): ?>
                                                <?php echo htmlspecialchars($record['invigilator2']); ?><br>
                                            <?php endif; ?>
                                            <?php if ($record['invigilator3']): ?>
                                                <?php echo htmlspecialchars($record['invigilator3']); ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </td>
                            <?php else: ?>
                                <td>
                                    <div class="staff-info">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($record['staff_name']); ?></h6>
                                        <small class="text-muted">ID: <?php echo htmlspecialchars($record['employee_id']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo htmlspecialchars($record['department_name'] ?? 'N/A'); ?></span>
                                </td>
                                <td>
                                    <div class="time-info">
                                        <small>
                                            <strong>In:</strong> <?php echo $record['check_in_time'] ? date('H:i', strtotime($record['check_in_time'])) : 'N/A'; ?><br>
                                            <strong>Out:</strong> <?php echo $record['check_out_time'] ? date('H:i', strtotime($record['check_out_time'])) : 'N/A'; ?>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($record['hours_worked']): ?>
                                        <span class="badge badge-success">
                                            <?php echo number_format($record['hours_worked'], 1); ?>h
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            
                            <td>
                                <span class="badge badge-secondary">
                                    <?php echo ucfirst($record['method'] ?? 'Manual'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo getAttendanceStatusColor($record['status']); ?>">
                                    <?php echo ucfirst($record['status']); ?>
                                </span>
                            </td>
                            
                            <?php if ($tab === 'student'): ?>
                            <td>
                                <small class="text-muted">75%</small>
                            </td>
                            <?php endif; ?>
                            
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewRecord(<?php echo $record['id']; ?>)" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" onclick="changeStatus(<?php echo $record['id']; ?>)" title="Change Status">
                                        <i class="fas fa-edit"></i>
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

<!-- Change Status Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change Attendance Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="statusForm">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="status" class="form-label">New Status</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="present">Present</option>
                            <option value="late">Late</option>
                            <option value="partial">Partial</option>
                            <option value="absent">Absent</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="reason" class="form-label">Reason (Optional)</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Enter reason for status change..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.stats-card.red .stats-card-icon {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.student-info h6, .exam-info h6, .staff-info h6 {
    color: var(--primary-green);
    font-weight: 600;
}

.time-info, .datetime-info, .invigilators-info {
    line-height: 1.4;
}

.class-module-info, .module-class-info {
    line-height: 1.3;
}

.btn-group .btn {
    border-radius: 0;
}

.btn-group .btn:first-child {
    border-top-left-radius: var(--border-radius);
    border-bottom-left-radius: var(--border-radius);
}

.btn-group .btn:last-child {
    border-top-right-radius: var(--border-radius);
    border-bottom-right-radius: var(--border-radius);
}
</style>

<?php
$inlineJS = "
document.addEventListener('DOMContentLoaded', function() {
    initializeSearch();
    initializeFilters();
});

function initializeSearch() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#attendanceTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
}

function initializeFilters() {
    // Filter functionality handled by filterRecords function
}

function filterRecords(status) {
    const rows = document.querySelectorAll('#attendanceTable tbody tr');
    
    rows.forEach(row => {
        if (status === 'all') {
            row.style.display = '';
        } else {
            const rowStatus = row.getAttribute('data-status');
            row.style.display = rowStatus === status ? '' : 'none';
        }
    });
}

function viewRecord(recordId) {
    // Implement view record functionality
    console.log('View record:', recordId);
}

function changeStatus(recordId) {
    const form = document.getElementById('statusForm');
    form.action = '?action=change_status&id=' + recordId + '&tab=" . $tab . "';
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}
";

require_once 'includes/footer.php';
?>
