<?php
/**
 * Student Assigned Class and Room
 * View assigned class details, classmates, and room assignments
 */

$pageTitle = 'My Class & Room';
require_once 'includes/header.php';

// StudentSecurity already initialized in header
$db = $security->getDatabase();
$studentData = $security->getStudentData();
$classId = $security->getClassId();
$departmentId = $security->getDepartmentId();
$facultyId = $security->getFacultyId();

// Get class details
$classDetails = $db->fetchRow(
    "SELECT c.*, d.name as department_name, d.code as department_code,
            f.name as faculty_name, f.code as faculty_code,
            r.name as room_name, r.location as room_location, r.capacity as room_capacity,
            (SELECT COUNT(*) FROM students WHERE class_id = c.id AND status = 'active') as student_count
     FROM classes c
     LEFT JOIN departments d ON c.department_id = d.id
     LEFT JOIN faculties f ON c.faculty_id = f.id
     LEFT JOIN rooms r ON c.room_id = r.id
     WHERE c.id = ?",
    [$classId]
);

// Get class leaders
$classLeaders = $db->fetchAll(
    "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.avatar
     FROM students s
     JOIN users u ON s.user_id = u.id
     WHERE s.class_id = ? AND (s.is_class_leader_boy = 1 OR s.is_class_leader_girl = 1) AND u.status = 'active'",
    [$classId]
);

// Get classmates
$classmates = $security->getClassmates(true);

// Get assigned modules count
$moduleCount = count($security->getAssignedModules());
?>

<div class="assigned-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2">My Class & Room Assignment</h2>
                <p class="text-muted mb-0">View your class details, classmates, and room assignment</p>
            </div>
            <div class="col-md-4 text-end">
                <span class="badge bg-primary fs-6">
                    <i class="fas fa-users me-1"></i>
                    <?php echo htmlspecialchars($classDetails['name'] ?? 'N/A'); ?>
                </span>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Class Information Card -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100 border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Class Information</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-6">
                            <p class="text-muted mb-1">Class Name</p>
                            <h6><?php echo htmlspecialchars($classDetails['name'] ?? 'N/A'); ?></h6>
                        </div>
                        <div class="col-6">
                            <p class="text-muted mb-1">Class Code</p>
                            <h6><?php echo htmlspecialchars($classDetails['code'] ?? 'N/A'); ?></h6>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <p class="text-muted mb-1">Department</p>
                            <h6><?php echo htmlspecialchars($classDetails['department_name'] ?? 'N/A'); ?></h6>
                        </div>
                        <div class="col-6">
                            <p class="text-muted mb-1">Faculty</p>
                            <h6><?php echo htmlspecialchars($classDetails['faculty_name'] ?? 'N/A'); ?></h6>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <p class="text-muted mb-1">Semester</p>
                            <h6><?php echo htmlspecialchars($classDetails['semester'] ?? 'N/A'); ?></h6>
                        </div>
                        <div class="col-6">
                            <p class="text-muted mb-1">Academic Year</p>
                            <h6><?php echo htmlspecialchars($classDetails['academic_year'] ?? 'N/A'); ?></h6>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <p class="text-muted mb-1">Total Students</p>
                            <h6><span class="badge bg-info"><?php echo (int)($classDetails['student_count'] ?? 0); ?></span></h6>
                        </div>
                        <div class="col-6">
                            <p class="text-muted mb-1">Assigned Modules</p>
                            <h6><span class="badge bg-success"><?php echo $moduleCount; ?></span></h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Room Assignment Card -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100 border-success">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-door-open me-2"></i>Room Assignment</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($classDetails['room_name'])): ?>
                        <div class="text-center mb-3">
                            <i class="fas fa-door-open fa-4x text-success mb-3"></i>
                            <h3 class="mb-2"><?php echo htmlspecialchars($classDetails['room_name']); ?></h3>
                            <p class="text-muted mb-3">
                                <i class="fas fa-map-marker-alt me-1"></i>
                                <?php echo htmlspecialchars($classDetails['room_location'] ?? 'Location not specified'); ?>
                            </p>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <p class="text-muted mb-1">Room Capacity</p>
                                <div class="progress" style="height: 25px;">
                                    <?php 
                                    $capacity = (int)($classDetails['room_capacity'] ?? 0);
                                    $studentCount = (int)($classDetails['student_count'] ?? 0);
                                    $percentage = $capacity > 0 ? min(100, ($studentCount / $capacity) * 100) : 0;
                                    $progressColor = $percentage > 90 ? 'danger' : ($percentage > 75 ? 'warning' : 'success');
                                    ?>
                                    <div class="progress-bar bg-<?php echo $progressColor; ?>" role="progressbar" 
                                         style="width: <?php echo $percentage; ?>%">
                                        <?php echo $studentCount; ?> / <?php echo $capacity; ?> students
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-door-closed fa-4x text-muted mb-3"></i>
                            <p class="text-muted">No room assigned yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Class Leaders Card -->
    <?php if (!empty($classLeaders)): ?>
    <div class="card mb-4 border-warning">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="fas fa-star me-2"></i>Class Leaders</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($classLeaders as $leader): ?>
                <div class="col-md-6 mb-3">
                    <div class="d-flex align-items-center">
                        <div class="avatar-circle me-3">
                            <?php if (!empty($leader['avatar'])): ?>
                                <img src="<?php echo htmlspecialchars($leader['avatar']); ?>" alt="Avatar" class="rounded-circle" width="60" height="60">
                            <?php else: ?>
                                <div class="avatar-placeholder rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                    <i class="fas fa-user fa-2x"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h6 class="mb-1">
                                <?php echo htmlspecialchars($leader['first_name'] . ' ' . $leader['last_name']); ?>
                                <span class="badge bg-warning text-dark ms-2">
                                    <?php echo $leader['is_class_leader_boy'] ? 'Boy Leader' : 'Girl Leader'; ?>
                                </span>
                            </h6>
                            <p class="text-muted mb-0 small">
                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($leader['email']); ?>
                            </p>
                            <?php if (!empty($leader['phone'])): ?>
                            <p class="text-muted mb-0 small">
                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($leader['phone']); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Classmates Card -->
    <div class="card">
        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-users me-2"></i>My Classmates</h5>
            <span class="badge bg-white text-info"><?php echo count($classmates); ?> students</span>
        </div>
        <div class="card-body">
            <?php if (!empty($classmates)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Registration Number</th>
                                <th>Email</th>
                                <th>Phone</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classmates as $index => $classmate): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($classmate['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars($classmate['avatar']); ?>" alt="Avatar" class="rounded-circle me-2" width="32" height="32">
                                        <?php else: ?>
                                            <div class="avatar-placeholder rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($classmate['first_name'] . ' ' . $classmate['last_name']); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($classmate['registration_number'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($classmate['email']); ?></td>
                                <td><?php echo htmlspecialchars($classmate['phone'] ?? 'N/A'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-users fa-4x text-muted mb-3"></i>
                    <p class="text-muted">No classmates found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    flex-shrink: 0;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}
</style>

<?php require_once 'includes/footer.php'; ?>

