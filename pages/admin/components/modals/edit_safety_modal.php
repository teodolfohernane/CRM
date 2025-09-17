<div class="modal fade" id="editSafetyUserModal<?= $user['id'] ?>" tabindex="-1"
    aria-labelledby="editSafetyUserModalLabel<?= $user['id'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editSafetyUserForm<?= $user['id'] ?>" method="POST" autocomplete="off" novalidate>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="editSafetyUserModalLabel<?= $user['id'] ?>">Edit Safety User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="name"
                            value="<?= htmlspecialchars($user['name']) ?? '' ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Birthdate</label>
                        <input type="date" class="form-control" name="birthdate"
                            value="<?= htmlspecialchars($user['birthdate'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email"
                            value="<?= htmlspecialchars($user['email']) ?? '' ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <small>(leave blank to keep current)</small></label>
                        <input type="password" class="form-control" name="password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('editSafetyUserForm<?= $user['id'] ?>');
        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(form);
                fetch('process/process_safety_user.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then(async r => {
                        let data;
                        try {
                            data = await r.json();
                        } catch (err) {
                            const text = await r.text();
                            showToast("Server error: " + text, "error");
                            return;
                        }
                        if (data.status === 'success') {
                            const modal = bootstrap.Modal.getInstance(document.getElementById('editSafetyUserModal<?= $user['id'] ?>'));
                            if (modal) modal.hide();
                            showToast(data.message || "Safety user updated successfully!");
                            setTimeout(() => {
                                window.location.replace(window.location.href.split('?')[0]);
                            }, 1700);
                        } else {
                            showToast(data.message || "Failed to update safety user.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>