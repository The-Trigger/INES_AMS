<?php
$pageTitle = 'Blog / Content';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'Blog', 'url' => 'blog.php']
];
require_once '../includes/header.php';

// Fetch posts
$db = new Database();
$posts = $db->fetchAll("SELECT id, title, status, created_at FROM blog_posts ORDER BY created_at DESC LIMIT 200");
?>
<div class="dashboard-card">
    <div class="card-header">
        <h3><i class="fas fa-blog"></i> Blog / Content</h3>
    </div>
    <div class="card-content">
		<div class="row">
			<div class="col-md-12 mb-3">
				<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPostModal">
					<i class="fas fa-plus"></i> Add Blog / Content
				</button>
			</div>
		</div>
		<div class="row">
			<div class="col-md-6 mb-3">
				<!-- Add Post Modal -->
				<div class="modal fade" id="addPostModal" tabindex="-1" aria-labelledby="addPostModalLabel" aria-hidden="true">
					<div class="modal-dialog modal-lg">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="addPostModalLabel">
									<i class="fas fa-plus"></i> Add Blog / Content
								</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body">
								<form id="addPostForm" action="../api/content.php" method="post">
					<input type="hidden" name="type" value="blog">
					<input type="hidden" name="action" value="create">
					<div class="mb-2">
						<label class="form-label">Title</label>
						<input type="text" name="title" class="form-control" required>
					</div>
					<div class="mb-2">
						<label class="form-label">Body</label>
						<!-- Custom Toolbar -->
						<div class="editor-toolbar mb-2 p-2 bg-light border rounded" style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
							<!-- Undo/Redo -->
							<button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatText('undo')" title="Undo">
								<i class="fas fa-undo"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatText('redo')" title="Redo">
								<i class="fas fa-redo"></i>
							</button>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Headers -->
							<select class="form-select form-select-sm" onchange="formatText('formatBlock', this.value); this.value='';" style="width: auto;" title="Heading">
								<option value="">Header</option>
								<option value="h1">H1</option>
								<option value="h2">H2</option>
								<option value="h3">H3</option>
								<option value="h4">H4</option>
								<option value="h5">H5</option>
								<option value="h6">H6</option>
								<option value="p">Normal</option>
							</select>
							
							<!-- Font Size -->
							<select class="form-select form-select-sm" onchange="changeFontSize(parseInt(this.value)); this.value='';" style="width: auto;" title="Font Size">
								<option value="">Size</option>
								<option value="8">8px</option>
								<option value="10">10px</option>
								<option value="12">12px</option>
								<option value="14">14px</option>
								<option value="16">16px</option>
								<option value="18">18px</option>
								<option value="20">20px</option>
								<option value="24">24px</option>
								<option value="28">28px</option>
								<option value="32">32px</option>
								<option value="36">36px</option>
								<option value="48">48px</option>
							</select>
							
							<!-- Font Family -->
							<select class="form-select form-select-sm" onchange="changeFontFamily(this.value); this.value='';" style="width: auto;" title="Font">
								<option value="">Font</option>
								<option value="Arial">Arial</option>
								<option value="Times New Roman">Times</option>
								<option value="Courier New">Courier</option>
								<option value="Georgia">Georgia</option>
								<option value="Verdana">Verdana</option>
								<option value="Comic Sans MS">Comic Sans</option>
							</select>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Text Formatting -->
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('bold')" title="Bold">
								<i class="fas fa-bold"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('italic')" title="Italic">
								<i class="fas fa-italic"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('underline')" title="Underline">
								<i class="fas fa-underline"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('strikeThrough')" title="Strikethrough">
								<i class="fas fa-strikethrough"></i>
							</button>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Superscript/Subscript -->
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('superscript')" title="Superscript">
								X<sup>2</sup>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('subscript')" title="Subscript">
								X<sub>2</sub>
							</button>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Text Color -->
							<div class="btn-group">
								<button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Text Color">
									<i class="fas fa-palette"></i>
								</button>
								<ul class="dropdown-menu p-2" style="min-width: 200px;">
									<li class="d-flex flex-wrap gap-1">
										<button type="button" class="btn btn-sm" style="background-color: #000000; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#000000')" title="Black"></button>
										<button type="button" class="btn btn-sm" style="background-color: #FF0000; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FF0000')" title="Red"></button>
										<button type="button" class="btn btn-sm" style="background-color: #00FF00; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#00FF00')" title="Green"></button>
										<button type="button" class="btn btn-sm" style="background-color: #0000FF; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#0000FF')" title="Blue"></button>
										<button type="button" class="btn btn-sm" style="background-color: #FFFF00; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFFF00')" title="Yellow"></button>
										<button type="button" class="btn btn-sm" style="background-color: #FF00FF; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FF00FF')" title="Magenta"></button>
										<button type="button" class="btn btn-sm" style="background-color: #00FFFF; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#00FFFF')" title="Cyan"></button>
										<button type="button" class="btn btn-sm" style="background-color: #FFA500; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFA500')" title="Orange"></button>
										<button type="button" class="btn btn-sm" style="background-color: #800080; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#800080')" title="Purple"></button>
										<button type="button" class="btn btn-sm" style="background-color: #FFC0CB; color: black; width: 30px; height: 30px;" onclick="formatText('foreColor', '#FFC0CB')" title="Pink"></button>
										<button type="button" class="btn btn-sm" style="background-color: #A52A2A; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#A52A2A')" title="Brown"></button>
										<button type="button" class="btn btn-sm" style="background-color: #808080; color: white; width: 30px; height: 30px;" onclick="formatText('foreColor', '#808080')" title="Gray"></button>
									</li>
								</ul>
							</div>
							
							<!-- Background Color -->
							<div class="btn-group">
								<button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Background Color">
									<i class="fas fa-fill-drip"></i>
								</button>
								<ul class="dropdown-menu p-2" style="min-width: 200px;">
									<li class="d-flex flex-wrap gap-1">
										<button type="button" class="btn btn-sm border" style="background-color: #FFFFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFFFF')" title="White"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #FFFF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFFF00')" title="Yellow"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #00FF00; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FF00')" title="Green"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #00FFFF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#00FFFF')" title="Cyan"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #FF00FF; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FF00FF')" title="Magenta"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #FFA500; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFA500')" title="Orange"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #FFC0CB; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#FFC0CB')" title="Pink"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #E6E6FA; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#E6E6FA')" title="Lavender"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #F0E68C; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#F0E68C')" title="Khaki"></button>
										<button type="button" class="btn btn-sm border" style="background-color: #D3D3D3; width: 30px; height: 30px;" onclick="formatText('hiliteColor', '#D3D3D3')" title="Light Gray"></button>
									</li>
								</ul>
							</div>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Alignment -->
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyLeft')" title="Align Left">
								<i class="fas fa-align-left"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyCenter')" title="Align Center">
								<i class="fas fa-align-center"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyRight')" title="Align Right">
								<i class="fas fa-align-right"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('justifyFull')" title="Justify">
								<i class="fas fa-align-justify"></i>
							</button>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Lists -->
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(false)" title="Bullet List">
								<i class="fas fa-list-ul"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="insertList(true)" title="Numbered List">
								<i class="fas fa-list-ol"></i>
							</button>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Indent -->
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('indent')" title="Increase Indent">
								<i class="fas fa-indent"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="formatText('outdent')" title="Decrease Indent">
								<i class="fas fa-outdent"></i>
							</button>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Insert -->
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="insertLink()" title="Insert Link">
								<i class="fas fa-link"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="insertImage()" title="Insert Image">
								<i class="fas fa-image"></i>
							</button>
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="insertHR()" title="Horizontal Rule">
								<i class="fas fa-minus"></i>
							</button>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Spacing -->
							<div class="btn-group">
								<button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Spacing">
									<i class="fas fa-text-height"></i>
								</button>
								<ul class="dropdown-menu">
									<li><a class="dropdown-item" href="#" onclick="insertSpacing('linebreak'); return false;">Line Break</a></li>
									<li><a class="dropdown-item" href="#" onclick="insertSpacing('paragraph'); return false;">Paragraph</a></li>
									<li><a class="dropdown-item" href="#" onclick="insertSpacing('nbsp'); return false;">Non-breaking Space</a></li>
								</ul>
							</div>
							
							<!-- Border -->
							<button type="button" class="btn btn-sm btn-outline-dark" onclick="toggleBorder()" title="Toggle Border">
								<i class="fas fa-border-style"></i>
							</button>
							
							<div class="border-start ps-2 ms-1"></div>
							
							<!-- Case -->
							<div class="btn-group">
								<button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" title="Change Case">
									<i class="fas fa-font"></i>
								</button>
								<ul class="dropdown-menu">
									<li><a class="dropdown-item" href="#" onclick="changeCase('uppercase'); return false;">UPPERCASE</a></li>
									<li><a class="dropdown-item" href="#" onclick="changeCase('lowercase'); return false;">lowercase</a></li>
									<li><a class="dropdown-item" href="#" onclick="changeCase('capitalize'); return false;">Capitalize</a></li>
								</ul>
							</div>
							
							<!-- Clear Formatting -->
							<button type="button" class="btn btn-sm btn-outline-warning" onclick="clearFormatting()" title="Clear Formatting">
								<i class="fas fa-eraser"></i>
							</button>
						</div>
						
						<!-- Contenteditable div for rich text editing -->
						<div class="form-control" id="bodyEditor" contenteditable="true" style="min-height: 300px; padding: 10px; overflow: auto;"></div>
						<!-- Hidden textarea to store content for form submission -->
						<textarea id="body" name="body" style="display: none;" required></textarea>
					</div>
									<div class="mb-2">
										<label class="form-label">Status</label>
										<select name="status" class="form-select">
											<option value="draft">Draft</option>
											<option value="published">Published</option>
										</select>
									</div>
								</form>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
								<button type="button" class="btn btn-primary" onclick="submitPostForm();">
									<i class="fas fa-save"></i> Add Post
								</button>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-md-12 mb-3">
				
				<script>
				// Rich text editor functions
				function formatText(command, value = null) {
					document.execCommand(command, false, value);
					document.getElementById('bodyEditor').focus();
				}

				function insertList(ordered) {
					const command = ordered ? 'insertOrderedList' : 'insertUnorderedList';
					document.execCommand(command, false, null);
					document.getElementById('bodyEditor').focus();
				}

				function changeFontSize(size) {
					const selection = window.getSelection();
					if (selection.rangeCount > 0) {
						const range = selection.getRangeAt(0);
						const span = document.createElement('span');
						span.style.fontSize = size + 'px';
						try {
							range.surroundContents(span);
						} catch(e) {
							span.textContent = range.toString();
							range.deleteContents();
							range.insertNode(span);
						}
					}
					document.getElementById('bodyEditor').focus();
				}

				function changeFontFamily(font) {
					document.execCommand('fontName', false, font);
					document.getElementById('bodyEditor').focus();
				}

				function insertLink() {
					const url = prompt('Enter URL:');
					if (url) {
						document.execCommand('createLink', false, url);
						document.getElementById('bodyEditor').focus();
					}
				}

				function insertImage() {
					const url = prompt('Enter image URL:');
					if (url) {
						document.execCommand('insertImage', false, url);
						document.getElementById('bodyEditor').focus();
					}
				}

				function insertHR() {
					document.execCommand('insertHorizontalRule', false, null);
					document.getElementById('bodyEditor').focus();
				}

				function changeCase(command) {
					const selection = window.getSelection();
					if (selection.rangeCount > 0) {
						const range = selection.getRangeAt(0);
						const text = range.toString();
						let newText = '';
						
						switch(command) {
							case 'uppercase':
								newText = text.toUpperCase();
								break;
							case 'lowercase':
								newText = text.toLowerCase();
								break;
							case 'capitalize':
								newText = text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
								break;
						}
						
						range.deleteContents();
						range.insertNode(document.createTextNode(newText));
					}
					document.getElementById('bodyEditor').focus();
				}

				function clearFormatting() {
					document.execCommand('removeFormat', false, null);
					document.getElementById('bodyEditor').focus();
				}

				function toggleBorder() {
					const selection = window.getSelection();
					if (selection.rangeCount > 0) {
						const range = selection.getRangeAt(0);
						const selectedElement = range.commonAncestorContainer.nodeType === Node.ELEMENT_NODE ? 
							range.commonAncestorContainer : range.commonAncestorContainer.parentElement;
						
						if (selectedElement.style.border) {
							selectedElement.style.border = '';
						} else {
							selectedElement.style.border = '1px solid #ccc';
							selectedElement.style.padding = '5px';
						}
					}
					document.getElementById('bodyEditor').focus();
				}

				function insertSpacing(type) {
					switch(type) {
						case 'linebreak':
							document.execCommand('insertLineBreak', false, null);
							break;
						case 'paragraph':
							document.execCommand('insertParagraph', false, null);
							break;
						case 'nbsp':
							document.execCommand('insertHTML', false, '&nbsp;');
							break;
					}
					document.getElementById('bodyEditor').focus();
				}

				// Sync contenteditable div content to hidden textarea before form submission
				function syncEditorContent() {
					const editor = document.getElementById('bodyEditor');
					const textarea = document.getElementById('body');
					if (editor && textarea) {
						textarea.value = editor.innerHTML;
					}
				}

				// Initialize editor
				document.addEventListener('DOMContentLoaded', function() {
					const editor = document.getElementById('bodyEditor');
					if (editor) {
						editor.style.minHeight = '300px';
						editor.style.border = '1px solid #ced4da';
						editor.style.padding = '10px';
						editor.style.borderRadius = '4px';
						editor.style.backgroundColor = '#fff';
						editor.style.overflow = 'auto';
						
						// Sync content on input
						editor.addEventListener('input', function() {
							syncEditorContent();
						});
					}
					
					// Sync before form submission
					const form = document.getElementById('addPostForm');
					if (form) {
						form.addEventListener('submit', function(e) {
							e.preventDefault();
							submitPostForm();
						});
					}
				});
				
				// Function to submit the post form
				function submitPostForm() {
					const form = document.getElementById('addPostForm');
					if (!form) return;
					
					syncEditorContent();
					
					// Get form data
					const formData = new FormData(form);
					
					// Submit via fetch
					fetch('../api/content.php', {
						method: 'POST',
						body: formData
					})
					.then(response => response.json())
					.then(data => {
						if (data.success) {
							// Close modal
							const modal = bootstrap.Modal.getInstance(document.getElementById('addPostModal'));
							if (modal) modal.hide();
							
							// If we have the post ID, fetch and display it
							if (data.id) {
								viewPost(data.id);
								// Clear form
								form.reset();
								const editor = document.getElementById('bodyEditor');
								if (editor) editor.innerHTML = '';
								const textarea = document.getElementById('body');
								if (textarea) textarea.value = '';
							} else {
								// Reload page to show new post in list
								location.reload();
							}
						} else {
							alert('Error: ' + (data.message || 'Failed to create post'));
						}
					})
					.catch(error => {
						console.error('Error:', error);
						alert('An error occurred while creating the post');
					});
				}
				});
				
				// Function to view a post
				function viewPost(postId) {
					// Fetch post details
					fetch('../api/content.php?type=blog&action=get&id=' + postId)
						.then(response => response.json())
						.then(data => {
							if (data.success && data.post) {
								showPostView(data.post);
								// Highlight the row in the table
								const row = document.getElementById('post-row-' + postId);
								if (row) {
									row.classList.add('table-info');
									row.scrollIntoView({ behavior: 'smooth', block: 'center' });
								}
							} else {
								// If get action doesn't exist, just reload
								location.reload();
							}
						})
						.catch(error => {
							console.error('Error:', error);
							// If error, just reload page
							location.reload();
						});
				}
				
				// Function to show post in view section
				function showPostView(post) {
					const viewSection = document.getElementById('viewPostSection');
					const titleEl = document.getElementById('viewPostTitle');
					const statusEl = document.getElementById('viewPostStatus');
					const dateEl = document.getElementById('viewPostDate');
					const bodyEl = document.getElementById('viewPostBody');
					
					if (viewSection && titleEl && statusEl && dateEl && bodyEl) {
						// Populate view section
						titleEl.textContent = post.title || 'Blog Post';
						statusEl.textContent = (post.status || 'draft').charAt(0).toUpperCase() + (post.status || 'draft').slice(1);
						statusEl.className = 'badge bg-' + (post.status === 'published' ? 'success' : 'warning');
						dateEl.textContent = post.created_at || 'N/A';
						bodyEl.innerHTML = post.body || 'No content';
						
						// Show view section and scroll to it
						viewSection.style.display = 'block';
						viewSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
					}
				}
				
				// Function to close view section
				function closeViewPost() {
					const viewSection = document.getElementById('viewPostSection');
					if (viewSection) {
						viewSection.style.display = 'none';
					}
					// Remove highlight from table rows
					document.querySelectorAll('.table-info').forEach(row => {
						row.classList.remove('table-info');
					});
				}
				</script>
			</div>
			<div class="col-md-6 mb-3">
				<!-- View Post Section (shown after creating new post) -->
				<div id="viewPostSection" style="display: none;" class="mb-3">
					<div class="card border-primary">
						<div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
							<h5 class="mb-0" id="viewPostTitle">View Post</h5>
							<button type="button" class="btn btn-sm btn-light" onclick="closeViewPost()">
								<i class="fas fa-times"></i>
							</button>
						</div>
						<div class="card-body">
							<div class="mb-3">
								<strong>Status:</strong> <span class="badge" id="viewPostStatus"></span>
								<strong class="ms-3">Created:</strong> <span id="viewPostDate"></span>
							</div>
							<hr>
							<div id="viewPostBody" class="post-content"></div>
						</div>
					</div>
				</div>
				
				<div class="table-responsive">
					<table class="table table-sm align-middle">
						<thead>
							<tr>
								<th>Title</th>
								<th>Status</th>
								<th>Created</th>
								<th>Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($posts)): ?>
								<tr><td colspan="4" class="text-muted text-center">No posts yet.</td></tr>
							<?php else: foreach ($posts as $p): ?>
								<tr id="post-row-<?php echo $p['id']; ?>">
									<td><?php echo htmlspecialchars($p['title']); ?></td>
									<td><?php echo htmlspecialchars(ucfirst($p['status'])); ?></td>
									<td><?php echo htmlspecialchars(formatDate($p['created_at'], 'Y-m-d H:i')); ?></td>
									<td>
										<button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="viewPost(<?php echo $p['id']; ?>)">
											View
										</button>
										<form action="../api/content.php" method="post" class="d-inline">
											<input type="hidden" name="type" value="blog">
											<input type="hidden" name="action" value="delete">
											<input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
											<button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this post?')">
												Delete
											</button>
										</form>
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
<?php include '../includes/footer.php'; ?>


