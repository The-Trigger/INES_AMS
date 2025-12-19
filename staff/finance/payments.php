<?php
$pageTitle = 'Payments & Sponsorship';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Payments', 'url' => 'payments.php']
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

$userRole = $currentUser['role'] ?? '';
$db = $security->getDatabase();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_sponsor':
                // Add new sponsor
                try {
                    // Check if required fields are present
                    if (empty($_POST['name']) || empty($_POST['sponsor_type'])) {
                        echo 'Error: Missing required fields';
                        exit;
                    }
                    
                    $sponsorData = [
                        'name' => sanitize($_POST['name']),
                        'email' => sanitize($_POST['email'] ?? ''),
                        'phone' => sanitize($_POST['phone'] ?? ''),
                        'address' => sanitize($_POST['address'] ?? ''),
                        'sponsor_type' => sanitize($_POST['sponsor_type']),
                        'status' => 'active',
                        'created_at' => date('Y-m-d H:i:s'),
                        'created_by' => $currentUser['id'] ?? 1
                    ];
                    
                    $sponsorId = $db->insert('sponsors', $sponsorData);
                    if ($sponsorId) {
                        $_SESSION['toast_message'] = 'Sponsor added successfully';
                        $_SESSION['toast_type'] = 'success';
                        echo 'Sponsor added successfully with ID: ' . $sponsorId;
                    } else {
                        echo 'Error: Failed to insert sponsor';
                    }
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error adding sponsor: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                    echo 'Error: ' . $e->getMessage();
                }
                break;
                
            case 'assign_sponsor':
                // Assign sponsor to student
                try {
                    $studentId = sanitize($_POST['student_id']);
                    $sponsorId = sanitize($_POST['sponsor_id']);
                    $financeSupport = sanitize($_POST['finance_support']);
                    
                    // Update student record
                    $db->update('students', [
                        'sponsor_id' => $sponsorId ?: null,
                        'finance_support' => $financeSupport
                    ], 'id = ?', [$studentId]);
                    
                    $_SESSION['toast_message'] = 'Sponsor assigned successfully';
                    $_SESSION['toast_type'] = 'success';
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error assigning sponsor: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                }
                break;
                
            case 'edit_sponsor':
                // Edit existing sponsor
                try {
                    $sponsorId = (int)$_POST['sponsor_id'];
                    
                    // Debug: Log the received data
                    error_log("Edit Sponsor Debug - ID: " . $sponsorId);
                    error_log("Edit Sponsor Debug - POST data: " . print_r($_POST, true));
                    
                    // Check if sponsor exists
                    $existingSponsor = $db->fetchRow("SELECT id FROM sponsors WHERE id = ?", [$sponsorId]);
                    if (!$existingSponsor) {
                        error_log("Edit Sponsor Debug - Sponsor not found");
                        echo 'Error: Sponsor not found';
                        exit;
                    }
                    
                    $sponsorData = [
                        'name' => sanitize($_POST['name']),
                        'email' => sanitize($_POST['email'] ?? ''),
                        'phone' => sanitize($_POST['phone'] ?? ''),
                        'address' => sanitize($_POST['address'] ?? ''),
                        'sponsor_type' => sanitize($_POST['sponsor_type']),
                        'status' => sanitize($_POST['status'] ?? 'active'),
                        'updated_at' => date('Y-m-d H:i:s'),
                        'updated_by' => $currentUser['id'] ?? 1
                    ];
                    
                    error_log("Edit Sponsor Debug - Update data: " . print_r($sponsorData, true));
                    
                    if ($db->update('sponsors', $sponsorData, 'id = ?', [$sponsorId])) {
                        error_log("Edit Sponsor Debug - Update successful");
                        $_SESSION['toast_message'] = 'Sponsor updated successfully';
                        $_SESSION['toast_type'] = 'success';
                        echo 'Sponsor updated successfully';
                    } else {
                        error_log("Edit Sponsor Debug - Update failed");
                        echo 'Error: Failed to update sponsor';
                    }
                } catch (Exception $e) {
                    error_log("Edit Sponsor Debug - Exception: " . $e->getMessage());
                    $_SESSION['toast_message'] = 'Error updating sponsor: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                    echo 'Error: ' . $e->getMessage();
                }
                break;
                
            case 'delete_sponsor':
                // Delete sponsor
                try {
                    $sponsorId = (int)$_POST['sponsor_id'];
                    
                    // Check if sponsor exists
                    $existingSponsor = $db->fetchRow("SELECT id, name FROM sponsors WHERE id = ?", [$sponsorId]);
                    if (!$existingSponsor) {
                        echo 'Error: Sponsor not found';
                        exit;
                    }
                    
                    // Check if sponsor has assigned students
                    $studentCount = $db->fetchRow("SELECT COUNT(*) as count FROM students WHERE sponsor_id = ?", [$sponsorId]);
                    if ($studentCount['count'] > 0) {
                        echo 'Error: Cannot delete sponsor. ' . $studentCount['count'] . ' student(s) are assigned to this sponsor.';
                        exit;
                    }
                    
                    if ($db->delete('sponsors', 'id = ?', [$sponsorId])) {
                        $_SESSION['toast_message'] = 'Sponsor deleted successfully';
                        $_SESSION['toast_type'] = 'success';
                        echo 'Sponsor deleted successfully';
                    } else {
                        echo 'Error: Failed to delete sponsor';
                    }
                } catch (Exception $e) {
                    $_SESSION['toast_message'] = 'Error deleting sponsor: ' . $e->getMessage();
                    $_SESSION['toast_type'] = 'error';
                    echo 'Error: ' . $e->getMessage();
                }
                break;
        }
        
        header('Location: payments.php');
        exit;
    }
}

// Fetch data for display
try {
    // Check if sponsors table exists
    $tableExists = $db->fetchAll("SHOW TABLES LIKE 'sponsors'");
    if (empty($tableExists)) {
        echo '<div class="alert alert-danger">Sponsors table does not exist. Please run the database setup script.</div>';
        $sponsors = [];
    } else {
        // Get all sponsors
        $sponsors = $db->fetchAll("
            SELECT s.*, 
                   (SELECT COUNT(*) FROM students WHERE sponsor_id = s.id) as sponsored_count
            FROM sponsors s 
            ORDER BY s.name
        ");
        
        // Debug: Check if sponsors were fetched
        if (empty($sponsors)) {
            echo '<div class="alert alert-warning">No sponsors found in database. Table exists but is empty.</div>';
        } else {
            echo '<!-- Debug: Found ' . count($sponsors) . ' sponsors -->';
        }
    }
    
    // Get all students with their sponsor information
    $students = $db->fetchAll("
        SELECT s.id, s.registration_number, s.finance_support, s.sponsor_id,
               u.first_name, u.last_name, u.email, u.phone,
               sp.name as sponsor_name, sp.sponsor_type,
               c.name as class_name, d.name as department_name
        FROM students s
        LEFT JOIN users u ON s.user_id = u.id
        LEFT JOIN sponsors sp ON s.sponsor_id = sp.id
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN departments d ON c.department_id = d.id
        WHERE s.status = 'active'
        ORDER BY u.last_name, u.first_name
    ");
    
// Get payment statistics
    $stats = [
        'total_students' => count($students),
        'self_sponsored' => 0,
        'scholarship' => 0,
        'other_sponsorship' => 0,
        'total_sponsors' => count($sponsors)
    ];
    
    foreach ($students as $student) {
        switch ($student['finance_support']) {
            case 'self_sponsored':
                $stats['self_sponsored']++;
                break;
            case 'scholarship':
                $stats['scholarship']++;
                break;
            default:
                $stats['other_sponsorship']++;
        }
    }
    
} catch (Exception $e) {
    error_log("Error fetching payment data: " . $e->getMessage());
    echo '<div class="alert alert-danger">Database Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    $sponsors = [];
    $students = [];
    $stats = [
        'total_students' => 0,
        'self_sponsored' => 0,
        'scholarship' => 0,
        'other_sponsorship' => 0,
        'total_sponsors' => 0
    ];
}

require_once '../includes/header.php';
?>

<!-- Toast Container -->
<div id="toast-container" class="toast-container"></div>

<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-credit-card"></i> Payments & Sponsorship Management</h3>
    </div>
    <div class="card-content">
        
        <!-- Statistics Cards -->
        <div class="stat-grid">
            <div class="stat-grid-item">
                <div class="stat-grid-icon students">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-grid-value"><?php echo $stats['total_students']; ?></div>
                <div class="stat-grid-label">Total Students</div>
            </div>
            <div class="stat-grid-item">
                <div class="stat-grid-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="stat-grid-value"><?php echo $stats['self_sponsored']; ?></div>
                <div class="stat-grid-label">Self Sponsored</div>
            </div>
            <div class="stat-grid-item">
                <div class="stat-grid-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-grid-value"><?php echo $stats['scholarship']; ?></div>
                <div class="stat-grid-label">Scholarship</div>
            </div>
            <div class="stat-grid-item">
                <div class="stat-grid-icon">
                    <i class="fas fa-hand-holding-heart"></i>
                </div>
                <div class="stat-grid-value"><?php echo $stats['total_sponsors']; ?></div>
                <div class="stat-grid-label">Total Sponsors</div>
            </div>
        </div>

        <!-- Tabs Navigation -->
        <div class="tabs-container">
            <div class="tabs-nav">
                <button class="tab-btn active" data-tab="view">
                    <i class="fas fa-eye"></i> View Students
                </button>
                <button class="tab-btn" data-tab="sponsors">
                    <i class="fas fa-hand-holding-heart"></i> Sponsors
                </button>
            </div>

            <!-- View Tab -->
            <div class="tab-content active" id="view-tab">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Registration No</th>
                                <th>Class</th>
                                <th>Department</th>
                                <th>Sponsor Type</th>
                                <th>Sponsor Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($students)): ?>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['registration_number']); ?></td>
                                        <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['department_name']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $student['finance_support'] === 'self_sponsored' ? 'bg-success' : 'bg-info'; ?>">
                                                <?php 
                                                $supportTypes = [
                                                    'self_sponsored' => 'Self Sponsored',
                                                    'scholarship' => 'Scholarship',
                                                    'chance_sponsor' => 'Chance Sponsor',
                                                    'new_life_sponsor' => 'New Life Sponsor'
                                                ];
                                                echo htmlspecialchars($supportTypes[$student['finance_support']] ?? ucfirst($student['finance_support']));
                                                ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['sponsor_name'] ?: 'N/A'); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="assignSponsor(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')">
                                                <i class="fas fa-user-plus"></i> Assign Sponsor
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No students found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Sponsors Tab -->
            <div class="tab-content" id="sponsors-tab">
                <div class="d-flex justify-content-between mb-3">
                    <h5>Sponsors Management</h5>
                    <button class="btn btn-primary" onclick="openAddSponsorModal()">
                        <i class="fas fa-plus"></i> Add Sponsor
                    </button>
                </div>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Sponsor Name</th>
                                <th>Type</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Sponsored Students</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($sponsors)): ?>
                                <?php foreach ($sponsors as $sponsor): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($sponsor['name']); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $sponsor['sponsor_type']))); ?></td>
                                        <td><?php echo htmlspecialchars($sponsor['email']); ?></td>
                                        <td><?php echo htmlspecialchars($sponsor['phone']); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $sponsor['sponsored_count']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $sponsor['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                                <?php echo ucfirst($sponsor['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-warning" onclick="editSponsor(<?php echo $sponsor['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteSponsor(<?php echo $sponsor['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No sponsors found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Assign Sponsor Modal -->
<div class="modal" id="assignSponsorModal">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Assign Sponsor to Student</h4>
            <button class="close-btn" onclick="closeModal('assignSponsorModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="assignSponsorForm">
                <input type="hidden" name="action" value="assign_sponsor">
                <input type="hidden" name="student_id" id="assignStudentId">
                
                <div class="mb-3">
                    <label class="form-label">Student</label>
                    <input type="text" class="form-control" id="assignStudentName" readonly>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Sponsor Type *</label>
                    <select class="form-control" name="finance_support" id="financeSupport" required onchange="toggleSponsorSelection()">
                        <option value="">Select Sponsor Type</option>
                        <option value="self_sponsored">Self Sponsored (No Sponsor)</option>
                        <option value="scholarship">Scholarship</option>
                        <option value="chance_sponsor">Chance Sponsor</option>
                        <option value="new_life_sponsor">New Life Sponsor</option>
                        <option value="other_sponsor">Other Sponsor</option>
                    </select>
                </div>
                
                <div class="mb-3" id="sponsorSelection" style="display: none;">
                    <label class="form-label">Select Sponsor *</label>
                    <select class="form-control" name="sponsor_id" id="sponsorSelect">
                        <option value="">Select Sponsor</option>
                        <?php foreach ($sponsors as $sponsor): ?>
                            <option value="<?php echo $sponsor['id']; ?>">
                                <?php echo htmlspecialchars($sponsor['name'] . ' - ' . ucfirst(str_replace('_', ' ', $sponsor['sponsor_type']))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('assignSponsorModal')">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="submitAssignSponsor()">Assign Sponsor</button>
        </div>
    </div>
</div>

<!-- Add Sponsor Modal -->
<div class="modal" id="addSponsorModal">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Add New Sponsor</h4>
            <button class="close-btn" onclick="closeModal('addSponsorModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="addSponsorForm">
                <input type="hidden" name="action" value="add_sponsor">
                
                <div class="mb-3">
                    <label class="form-label">Sponsor Name *</label>
                    <input type="text" class="form-control" name="name" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Sponsor Type *</label>
                    <select class="form-control" name="sponsor_type" required>
                        <option value="">Select Type</option>
                        <option value="individual">Individual</option>
                        <option value="organization">Organization</option>
                        <option value="government">Government</option>
                        <option value="ngo">NGO</option>
                        <option value="religious">Religious Institution</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="tel" class="form-control" name="phone">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea class="form-control" name="address" rows="3"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('addSponsorModal')">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="submitAddSponsor()">Add Sponsor</button>
        </div>
    </div>
</div>

<!-- Edit Sponsor Modal -->
<div class="modal" id="editSponsorModal">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Edit Sponsor</h4>
            <button class="close-btn" onclick="closeModal('editSponsorModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="editSponsorForm">
                <input type="hidden" name="sponsor_id" id="edit_sponsor_id">
                
                <div class="mb-3">
                    <label class="form-label">Sponsor Name *</label>
                    <input type="text" class="form-control" name="name" id="edit_name" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" id="edit_email">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="tel" class="form-control" name="phone" id="edit_phone">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea class="form-control" name="address" id="edit_address" rows="3"></textarea>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Sponsor Type *</label>
                    <select class="form-control" name="sponsor_type" id="edit_sponsor_type" required>
                        <option value="">Select Type</option>
                        <option value="individual">Individual</option>
                        <option value="organization">Organization</option>
                        <option value="government">Government</option>
                        <option value="religious">Religious Institution</option>
                        <option value="ngo">NGO</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select class="form-control" name="status" id="edit_status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('editSponsorModal')">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="saveEditedSponsor()">Update Sponsor</button>
        </div>
    </div>
</div>

<style>
/* Payments Page Styles - Based on Staff Theme */

/* Main Container */
.payments-container {
    padding: 20px;
    max-width: 1400px;
    margin: 0 auto;
}

/* Statistics Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
    border-left: 4px solid #ffc107;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.stat-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #4ef8b7b0, #e8ea54);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 20px;
    color: rgb(0, 0, 0);
    font-size: 1.5rem;
}

.stat-content h3 {
    margin: 0 0 5px 0;
    font-size: 2rem;
    font-weight: 700;
    color: #2c3e50;
}

.stat-content p {
    margin: 0;
    color: #7f8c8d;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Dashboard Card */
.dashboard-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    transition: all 0.3s ease;
}

.dashboard-card:hover {
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.card-header {
    padding: 20px 25px;
    border-bottom: 1px solid #ecf0f1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8f9fa;
}

.card-header h3 {
    margin: 0;
    font-size: 1.2rem;
    color: #2c3e50;
    display: flex;
    align-items: center;
}

.card-header h3 i {
    margin-right: 10px;
    color: #ffc107;
}

.card-content {
    padding: 25px;
}

/* Tabs Container */
.tabs-container {
    margin-top: 2rem;
}

/* Tab Navigation - Yellow Theme */
.tabs-nav {
    display: flex;
    border-bottom: 2px solid #ffc107;
    margin-bottom: 1.5rem;
}

.tab-btn {
    background: linear-gradient(135deg, #fff3cd, #ffecb3);
    color: #856404;
    border: 1px solid #ffc107;
    border-bottom: 3px solid transparent;
    padding: 1rem 1.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 500;
    border-radius: 6px 6px 0 0;
    margin-right: 2px;
}

.tab-btn:hover {
    background: linear-gradient(135deg, #ffecb3, #ffe082);
    color: #856404;
    transform: translateY(-1px);
}

.tab-btn.active {
    background: linear-gradient(135deg, #ffc107, #ffb300);
    color: #212529;
    border-color: #ffc107;
    box-shadow: 0 2px 8px rgba(255, 193, 7, 0.3);
}

/* Tab Content */
.tab-content {
    display: none;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    padding: 25px;
}

.tab-content.active {
    display: block;
}

/* Button Styles - Yellow Theme */
.btn {
    display: inline-block;
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    font-size: 1rem;
    font-weight: 500;
    text-decoration: none;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

/* Primary Yellow Buttons */
.btn-primary {
    background: linear-gradient(135deg, #ffc107, #ffb300);
    color: #212529;
    box-shadow: 0 4px 12px rgba(255, 193, 7, 0.3);
}

.btn-primary:hover {
    background: linear-gradient(135deg, #ffb300, #ff9800);
    color: #212529;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255, 193, 7, 0.4);
}

/* Secondary Buttons */
.btn-secondary {
    background: linear-gradient(135deg, #fff3cd, #ffecb3);
    color: #856404;
    border: 1px solid #ffc107;
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #ffecb3, #ffe082);
    color: #856404;
    transform: translateY(-1px);
}

/* Small Buttons */
.btn-sm {
    padding: 6px 12px;
    font-size: 0.875rem;
}

/* Table Action Buttons - Keep Original Colors */
.table .btn {
    padding: 4px 8px;
    font-size: 0.8rem;
    margin: 0 2px;
}

.table .btn-primary {
    background: #0d6efd !important;
    color: white !important;
    border-color: #0d6efd !important;
}

.table .btn-primary:hover {
    background: #0b5ed7 !important;
    border-color: #0a58ca !important;
}

.table .btn-success {
    background: #198754 !important;
    color: white !important;
    border-color: #198754 !important;
}

.table .btn-success:hover {
    background: #157347 !important;
    border-color: #146c43 !important;
}

.table .btn-info {
    background: #0dcaf0 !important;
    color: white !important;
    border-color: #0dcaf0 !important;
}

.table .btn-info:hover {
    background: #3dd5f3 !important;
    border-color: #0fb9d1 !important;
}

.table .btn-danger {
    background: #dc3545 !important;
    color: white !important;
    border-color: #dc3545 !important;
}

.table .btn-danger:hover {
    background: #bb2d3b !important;
    border-color: #b02a37 !important;
}

.table .btn-warning {
    background: #ffc107 !important;
    color: #000 !important;
    border-color: #ffc107 !important;
}

.table .btn-warning:hover {
    background: #ffca2c !important;
    border-color: #ffc720 !important;
}

/* Badge Styles */
.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-success {
    background: #28a745;
    color: white;
}

.badge-info {
    background: #17a2b8;
    color: white;
}

.badge-warning {
    background: #ffc107;
    color: #212529;
}

.badge-secondary {
    background: #6c757d;
    color: white;
}

/* Table Styles */
.data-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
}

.data-table th,
.data-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ecf0f1;
}

.data-table th {
    background: #f8f9fa;
    font-weight: 600;
    color: #2c3e50;
}

.data-table tbody tr:hover {
    background: #f8f9fa;
}

/* Modal Styles - Based on Staff Theme */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1060;
    animation: fadeIn 0.3s ease;
}

.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white;
    border-radius: 12px;
    max-width: 600px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    animation: slideIn 0.3s ease;
}

.modal-header {
    padding: 20px 25px;
    border-bottom: 1px solid #ecf0f1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8f9fa;
}

.modal-header h3 {
    margin: 0;
    color: #2c3e50;
}

.close-btn {
    background: none;
    border: none;
    font-size: 1.2rem;
    color: #7f8c8d;
    cursor: pointer;
    padding: 5px;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.close-btn:hover {
    background: #e74c3c;
    color: white;
}

.modal-body {
    padding: 25px;
}

.modal-footer {
    padding: 20px 25px;
    border-top: 1px solid #ecf0f1;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    background: #f8f9fa;
}

/* Modal Footer Buttons - Yellow Theme */
.modal-footer .btn:not(.table .btn):not(.btn-sm) {
    background: linear-gradient(135deg, #ffc107, #ffb300);
    color: #212529;
    border: 1px solid #ffc107;
}

.modal-footer .btn:not(.table .btn):not(.btn-sm):hover {
    background: linear-gradient(135deg, #ffb300, #ff9800);
    color: #212529;
}

.modal-footer .btn-secondary:not(.table .btn):not(.btn-sm) {
    background: linear-gradient(135deg, #fff3cd, #ffecb3);
    color: #856404;
}

.modal-footer .btn-secondary:not(.table .btn):not(.btn-sm):hover {
    background: linear-gradient(135deg, #ffecb3, #ffe082);
    color: #856404;
}

/* Form Styles */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #2c3e50;
}

.form-control {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: #ffc107;
    box-shadow: 0 0 0 2px rgba(255, 193, 7, 0.2);
}

/* Utility Classes */
.mb-3 { margin-bottom: 1rem; }
.text-center { text-align: center; }
.d-flex { display: flex; }
.justify-content-between { justify-content: space-between; }
.align-items-center { align-items: center; }
.gap-1 { gap: 0.25rem; }

/* Animations */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideIn {
    from { transform: translateY(-50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

/* Toast Container */
.toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1070;
}

.toast {
    background: white;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 10px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    border-left: 4px solid #ffc107;
    animation: slideInRight 0.3s ease;
}

.toast.success {
    border-left-color: #28a745;
}

.toast.error {
    border-left-color: #dc3545;
}

.toast.info {
    border-left-color: #17a2b8;
}

@keyframes slideInRight {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
</style>
<script>
// Tab functionality
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const tabName = this.dataset.tab;
        
        // Remove active class from all tabs and buttons
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        // Add active class to clicked tab and content
        this.classList.add('active');
        document.getElementById(tabName + '-tab').classList.add('active');
    });
});

// Modal functions
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Sponsor assignment
function assignSponsor(studentId, studentName) {
    document.getElementById('assignStudentId').value = studentId;
    document.getElementById('assignStudentName').value = studentName;
    openModal('assignSponsorModal');
}

function toggleSponsorSelection() {
    const financeSupport = document.getElementById('financeSupport').value;
    const sponsorSelection = document.getElementById('sponsorSelection');
    
    if (financeSupport === 'self_sponsored') {
        sponsorSelection.style.display = 'none';
        document.getElementById('sponsorSelect').required = false;
    } else {
        sponsorSelection.style.display = 'block';
        document.getElementById('sponsorSelect').required = true;
    }
}

function openAddSponsorModal() {
    // Reset form
    document.getElementById('addSponsorForm').reset();
    openModal('addSponsorModal');
}

function submitAssignSponsor() {
    const form = document.getElementById('assignSponsorForm');
    const formData = new FormData(form);
    
    // Validate form
    if (!formData.get('finance_support')) {
        alert('Please select a sponsor type');
        return;
    }
    
    if (formData.get('finance_support') !== 'self_sponsored' && !formData.get('sponsor_id')) {
        alert('Please select a sponsor');
        return;
    }
    
    // Submit form
    fetch('payments.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        closeModal('assignSponsorModal');
        location.reload();
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error assigning sponsor');
    });
}

// Add sponsor
function openAddSponsorModal() {
    // Reset form
    document.getElementById('addSponsorForm').reset();
    openModal('addSponsorModal');
}

function submitAddSponsor() {
    const form = document.getElementById('addSponsorForm');
    const formData = new FormData(form);
    
    // Validate required fields
    const name = formData.get('name');
    const sponsorType = formData.get('sponsor_type');
    
    if (!name || !name.trim()) {
        alert('Please enter sponsor name');
        return;
    }
    
    if (!sponsorType || sponsorType === '') {
        alert('Please select sponsor type');
        return;
    }
    
    // Submit form
    fetch('payments.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        console.log('Response:', data);
        closeModal('addSponsorModal');
        // Show success message
        showToast('Sponsor added successfully!', 'success');
        // Reload after a short delay
        setTimeout(() => {
            location.reload();
        }, 1000);
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error adding sponsor: ' + error.message);
    });
}

// Edit sponsor
function editSponsor(sponsorId) {
    // Get sponsor data directly from the table row
    const row = document.querySelector(`tr:has(button[onclick="editSponsor(${sponsorId})"])`);
    if (!row) {
        alert('Error: Could not find sponsor data');
        return;
    }
    
    const cells = row.getElementsByTagName('td');
    
    // Extract data from table cells
    const sponsorData = {
        id: sponsorId,
        name: cells[0].textContent.trim(),
        email: cells[1].textContent.trim(),
        phone: cells[2].textContent.trim(),
        sponsor_type: cells[3].textContent.trim(),
        status: cells[4].textContent.trim().toLowerCase(),
        address: '' // Address not shown in table, will be empty
    };
    
    // Populate edit modal
    document.getElementById('edit_sponsor_id').value = sponsorData.id;
    document.getElementById('edit_name').value = sponsorData.name;
    document.getElementById('edit_email').value = sponsorData.email;
    document.getElementById('edit_phone').value = sponsorData.phone;
    document.getElementById('edit_address').value = sponsorData.address;
    document.getElementById('edit_sponsor_type').value = sponsorData.sponsor_type;
    document.getElementById('edit_status').value = sponsorData.status;
    
    // Show modal
    document.getElementById('editSponsorModal').style.display = 'block';
}

// Delete sponsor
function deleteSponsor(sponsorId) {
    if (confirm('Are you sure you want to delete this sponsor? This action cannot be undone.')) {
        // Create and submit form
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'payments.php';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete_sponsor';
        
        const sponsorIdInput = document.createElement('input');
        sponsorIdInput.type = 'hidden';
        sponsorIdInput.name = 'sponsor_id';
        sponsorIdInput.value = sponsorId;
        
        form.appendChild(actionInput);
        form.appendChild(sponsorIdInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Save edited sponsor
function saveEditedSponsor() {
    const form = document.getElementById('editSponsorForm');
    const formData = new FormData(form);
    
    // Add action
    formData.append('action', 'edit_sponsor');
    
    fetch('payments.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        if (data.includes('Error:')) {
            alert('Error updating sponsor: ' + data);
        } else {
            // Close modal and reload page
            document.getElementById('editSponsorModal').style.display = 'none';
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating sponsor');
    });
}

// Close modals when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Toast notification system
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    toast.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation' : 'info'}-circle"></i>
        ${message}
        <button onclick="this.parentElement.remove()">&times;</button>
    `;
    
    document.getElementById('toast-container').appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 5000);
}

// Check for session messages
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['toast_message'])): ?>
        showToast('<?php echo addslashes($_SESSION['toast_message']); ?>', '<?php echo $_SESSION['toast_type']; ?>');
        <?php 
        unset($_SESSION['toast_message']);
        unset($_SESSION['toast_type']);
        ?>
    <?php endif; ?>
});
</script>

<?php include '../includes/footer.php'; ?>


