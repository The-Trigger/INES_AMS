<?php
/**
 * Draft Management Page
 * Create, edit, and manage drafts with auto-save functionality
 */

$pageTitle = 'Draft Management';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Drafts', 'url' => 'drafts.php']
];

require_once '../includes/header.php';

// Validate access
validateStaffAccess();

$security = new StaffSecurity();
$currentUser = $security->getCurrentUser();
$scope = $security->getAssignedScope();
$db = $security->getDatabase();

$draftManager = new DraftManager();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $security->validateCSRF();
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_draft') {
        $draftData = [
            'title' => $_POST['title'] ?? '',
            'content' => $_POST['content'] ?? '',
            'type' => $_POST['type'] ?? 'general'
        ];
        
        $draftId = $draftManager->createDraft($draftData);
        
        if ($draftId) {
            setFlashMessage('Draft created successfully.', 'success');
            redirect('drafts.php?action=edit&id=' . $draftId);
        } else {
            setFlashMessage('Failed to create draft.', 'error');
        }
    }
    
    if ($action === 'update_draft') {
        $draftId = (int)($_POST['draft_id'] ?? 0);
        $draftData = [
            'title' => $_POST['title'] ?? '',
            'content' => $_POST['content'] ?? ''
        ];
        
        $updated = $draftManager->updateDraft($draftId, $draftData);
        
        if ($updated) {
            setFlashMessage('Draft updated successfully.', 'success');
        } else {
            setFlashMessage('Failed to update draft.', 'error');
        }
    }
    
    if ($action === 'submit_draft') {
        $draftId = (int)($_POST['draft_id'] ?? 0);
        
        $submitted = $draftManager->submitDraft($draftId);
        
        if ($submitted) {
            setFlashMessage('Draft submitted for approval.', 'success');
        } else {
            setFlashMessage('Failed to submit draft.', 'error');
        }
    }
    
    if ($action === 'delete_draft') {
        $draftId = (int)($_POST['draft_id'] ?? 0);
        
        $deleted = $db->delete('staff_drafts', 
            'id = ? AND user_id = ? AND status = "draft"', 
            [$draftId, $currentUser['id']]
        );
        
        if ($deleted) {
            $security->logActivity('draft_deleted', ['draft_id' => $draftId]);
            setFlashMessage('Draft deleted successfully.', 'success');
        } else {
            setFlashMessage('Failed to delete draft.', 'error');
        }
    }
}

// Get filters
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build filter conditions
$whereConditions = ['user_id = ?'];
$params = [$currentUser['id']];

if (!empty($type)) {
    $whereConditions[] = 'type = ?';
    $params[] = $type;
}

if (!empty($status)) {
    $whereConditions[] = 'status = ?';
    $params[] = $status;
}

if (!empty($search)) {
    $whereConditions[] = '(title LIKE ? OR content LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$whereClause = implode(' AND ', $whereConditions);

// Get drafts
$drafts = $db->fetchAll(
    "SELECT * FROM staff_drafts 
     WHERE {$whereClause} 
     ORDER BY updated_at DESC",
    $params
);

// Get current draft for editing
$currentDraft = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $draftId = (int)$_GET['id'];
    $currentDraft = $db->fetchRow(
        "SELECT * FROM staff_drafts WHERE id = ? AND user_id = ?",
        [$draftId, $currentUser['id']]
    );
}

include '../includes/header.php';
?>

<div class="drafts-container">
    <!-- Page Header -->
    <div class="page-header-section">
        <div class="header-content">
            <h1>Draft Management</h1>
            <p>Create and manage your drafts with auto-save functionality</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-primary" onclick="showCreateDraftModal()">
                <i class="fas fa-plus"></i> New Draft
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-section">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <input type="text" name="search" placeholder="Search drafts..." 
                       value="<?php echo htmlspecialchars($search); ?>" class="form-control">
            </div>
            
            <div class="filter-group">
                <select name="type" class="form-control">
                    <option value="">All Types</option>
                    <option value="announcement" <?php echo $type === 'announcement' ? 'selected' : ''; ?>>Announcement</option>
                    <option value="assignment" <?php echo $type === 'assignment' ? 'selected' : ''; ?>>Assignment</option>
                    <option value="timetable_note" <?php echo $type === 'timetable_note' ? 'selected' : ''; ?>>Timetable Note</option>
                    <option value="general" <?php echo $type === 'general' ? 'selected' : ''; ?>>General</option>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>
            
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="drafts.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            </div>
        </form>
    </div>

    <!-- Drafts Table -->
    <div class="table-container">
        <div class="table-header">
            <h3>Drafts (<?php echo count($drafts); ?> total)</h3>
            <div class="table-actions">
                <span class="text-muted">Auto-save enabled</span>
            </div>
        </div>
        
        <?php if (empty($drafts)): ?>
            <div class="empty-state">
                <i class="fas fa-file-alt"></i>
                <h3>No drafts found</h3>
                <p>No drafts match your current filters or no drafts have been created yet.</p>
                <button class="btn btn-primary" onclick="showCreateDraftModal()">
                    <i class="fas fa-plus"></i> Create First Draft
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($drafts as $draft): ?>
                            <tr>
                                <td>
                                    <div class="draft-title">
                                        <strong><?php echo htmlspecialchars($draft['title']); ?></strong>
                                        <?php if ($draft['status'] === 'draft'): ?>
                                            <span class="auto-save-indicator">
                                                <i class="fas fa-save"></i> Auto-saved
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $draft['type'])); ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo getStatusBadgeClass($draft['status']); ?>">
                                        <?php echo ucfirst($draft['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-muted">
                                        <?php echo date('M d, Y H:i', strtotime($draft['created_at'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-muted">
                                        <?php echo timeAgo($draft['updated_at']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewDraft(<?php echo $draft['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($draft['status'] === 'draft'): ?>
                                            <button class="btn btn-sm btn-outline-warning" onclick="editDraft(<?php echo $draft['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-success" onclick="submitDraft(<?php echo $draft['id']; ?>)">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteDraft(<?php echo $draft['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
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

<!-- Create Draft Modal -->
<div class="modal" id="createDraftModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create New Draft</h3>
            <button class="modal-close" onclick="closeCreateModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form id="createDraftForm" method="POST" data-draft="true">
                <input type="hidden" name="action" value="create_draft">
                
                <div class="form-group">
                    <label for="title">Title *</label>
                    <input type="text" id="title" name="title" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="type">Type *</label>
                    <select id="type" name="type" class="form-control" required>
                        <option value="">Select Type</option>
                        <option value="announcement">Announcement</option>
                        <option value="assignment">Assignment</option>
                        <option value="timetable_note">Timetable Note</option>
                        <option value="general">General</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="content">Content *</label>
                    <textarea id="content" name="content" class="form-control" rows="10" required></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Draft
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeCreateModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Draft Modal -->
<div class="modal" id="editDraftModal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h3>Edit Draft</h3>
            <button class="modal-close" onclick="closeEditModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form id="editDraftForm" method="POST" data-draft="true">
                <input type="hidden" name="action" value="update_draft">
                <input type="hidden" name="draft_id" id="editDraftId">
                
                <div class="form-group">
                    <label for="editTitle">Title *</label>
                    <input type="text" id="editTitle" name="title" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="editContent">Content *</label>
                    <textarea id="editContent" name="content" class="form-control" rows="15" required></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" class="btn btn-success" onclick="submitDraftForm()">
                        <i class="fas fa-paper-plane"></i> Submit for Approval
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Draft Modal -->
<div class="modal" id="viewDraftModal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h3 id="viewDraftTitle">Draft Preview</h3>
            <button class="modal-close" onclick="closeViewModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div id="viewDraftContent">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="modal-close" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this draft? This action cannot be undone.</p>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="action" value="delete_draft">
                <input type="hidden" name="draft_id" id="deleteDraftId">
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            <button type="submit" form="deleteForm" class="btn btn-danger">Delete Draft</button>
        </div>
    </div>
</div>

<?php
// Helper function
function getStatusBadgeClass($status) {
    $classes = [
        'draft' => 'secondary',
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'published' => 'primary'
    ];
    return $classes[$status] ?? 'secondary';
}

$inlineJS = "
function showCreateDraftModal() {
    document.getElementById('createDraftModal').classList.add('show');
    document.getElementById('createDraftModal').style.display = 'flex';
}

function closeCreateModal() {
    document.getElementById('createDraftModal').classList.remove('show');
    setTimeout(() => {
        document.getElementById('createDraftModal').style.display = 'none';
    }, 300);
}

function editDraft(draftId) {
    // Load draft data via AJAX
    fetch('api/drafts.php?action=view&id=' + draftId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const draft = data.draft;
                document.getElementById('editDraftId').value = draft.id;
                document.getElementById('editTitle').value = draft.title;
                document.getElementById('editContent').value = draft.content;
                
                document.getElementById('editDraftModal').classList.add('show');
                document.getElementById('editDraftModal').style.display = 'flex';
            } else {
                alert('Failed to load draft: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while loading the draft');
        });
}

function closeEditModal() {
    document.getElementById('editDraftModal').classList.remove('show');
    setTimeout(() => {
        document.getElementById('editDraftModal').style.display = 'none';
    }, 300);
}

function viewDraft(draftId) {
    // Load draft data via AJAX
    fetch('api/drafts.php?action=view&id=' + draftId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const draft = data.draft;
                document.getElementById('viewDraftTitle').textContent = draft.title;
                document.getElementById('viewDraftContent').innerHTML = `
                    <div class='draft-preview'>
                        <div class='preview-meta'>
                            <span class='badge badge-info'>\${draft.type.charAt(0).toUpperCase() + draft.type.slice(1).replace('_', ' ')}</span>
                            <span class='badge badge-\${getStatusBadgeClass(draft.status)}'>\${draft.status.charAt(0).toUpperCase() + draft.status.slice(1)}</span>
                            <span class='text-muted'>Created: \${new Date(draft.created_at).toLocaleDateString()}</span>
                        </div>
                        <div class='preview-content'>
                            \${draft.content.replace(/\\n/g, '<br>')}
                        </div>
                    </div>
                `;
                
                document.getElementById('viewDraftModal').classList.add('show');
                document.getElementById('viewDraftModal').style.display = 'flex';
            } else {
                alert('Failed to load draft: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while loading the draft');
        });
}

function closeViewModal() {
    document.getElementById('viewDraftModal').classList.remove('show');
    setTimeout(() => {
        document.getElementById('viewDraftModal').style.display = 'none';
    }, 300);
}

function submitDraft(draftId) {
    if (confirm('Are you sure you want to submit this draft for approval?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type='hidden' name='action' value='submit_draft'>
            <input type='hidden' name='draft_id' value='${draftId}'>
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function submitDraftForm() {
    if (confirm('Are you sure you want to submit this draft for approval?')) {
        const form = document.getElementById('editDraftForm');
        const submitInput = document.createElement('input');
        submitInput.type = 'hidden';
        submitInput.name = 'action';
        submitInput.value = 'submit_draft';
        form.appendChild(submitInput);
        form.submit();
    }
}

function deleteDraft(draftId) {
    document.getElementById('deleteDraftId').value = draftId;
    document.getElementById('deleteModal').classList.add('show');
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('show');
    setTimeout(() => {
        document.getElementById('deleteModal').style.display = 'none';
    }, 300);
}

function getStatusBadgeClass(status) {
    const classes = {
        'draft': 'secondary',
        'pending': 'warning',
        'approved': 'success',
        'rejected': 'danger',
        'published': 'primary'
    };
    return classes[status] || 'secondary';
}
";

include '../includes/footer.php';
?>
