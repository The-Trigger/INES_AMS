<?php
$pageTitle = 'Student Support';
require_once 'includes/header.php';
?>

<div class="container-fluid">
	<div class="row">
		<div class="col-lg-8">
			<div class="card">
				<div class="card-header">
					<h5 class="mb-0">
						<i class="fas fa-life-ring text-primary me-2"></i>
						Contact Student Support
					</h5>
				</div>
				<div class="card-body">
					<form id="supportForm" class="needs-validation" novalidate>
						<?php echo CSRFProtection::field(); ?>
						<input type="hidden" name="target_type" value="support">
						<div class="mb-3">
							<label for="support_subject" class="form-label">Subject</label>
							<input type="text" id="support_subject" class="form-control" maxlength="120" placeholder="Brief subject (optional)">
						</div>
						<div class="mb-3">
							<label for="support_body" class="form-label">Describe your issue <span class="text-danger">*</span></label>
							<textarea id="support_body" name="message_body" class="form-control" rows="6" required placeholder="Provide details so we can help you quickly."></textarea>
							<div class="invalid-feedback">Please describe your issue.</div>
						</div>
						<div class="d-grid">
							<button type="submit" class="btn btn-warning text-dark">
								<i class="fas fa-paper-plane me-1"></i>Submit Request
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<div class="col-lg-4">
			<div class="card">
				<div class="card-header">
					<h6 class="mb-0">Tips</h6>
				</div>
				<div class="card-body">
					<ul class="mb-0">
						<li>Include module codes or invoice references if relevant.</li>
						<li>Attach screenshots via Messages if needed.</li>
						<li>Check Announcements for known issues.</li>
					</ul>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
document.getElementById('supportForm').addEventListener('submit', function(e) {
	e.preventDefault();
	const form = e.target;
	if (!form.checkValidity()) {
		form.classList.add('was-validated');
		return;
	}
	const body = document.getElementById('support_body').value;
	const subject = document.getElementById('support_subject').value.trim();
	const formData = new FormData(form);
	if (subject) {
		formData.set('message_body', `[${subject}] ` + formData.get('message_body'));
	}
	fetch('controllers/messageController.php?action=send', {
		method: 'POST',
		headers: { 'X-CSRF-TOKEN': window.csrfToken },
		body: formData
	})
	.then(r => r.json())
	.then(data => {
		if (data.success) {
			form.reset();
			form.classList.remove('was-validated');
			StudentPortal?.showToast?.('Support request sent', 'success');
		} else {
			StudentPortal?.showToast?.(data.message || 'Failed to send request', 'error');
		}
	})
	.catch(() => {
		StudentPortal?.showToast?.('Error sending request', 'error');
	});
});
</script>

<?php require_once 'includes/footer.php'; ?>

