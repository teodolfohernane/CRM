<div class="modal fade" id="deleteSafetyUserModal<?= $user['id'] ?>" tabindex="-1"
    aria-labelledby="deleteSafetyUserModalLabel<?= $user['id'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <form id="deleteSafetyUserForm<?= $user['id'] ?>" method="POST" autocomplete="off" novalidate>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteSafetyUserModalLabel<?= $user['id'] ?>">Delete Safety User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete
                    <strong><?= ucwords(strtolower(htmlspecialchars($user['name']))) ?></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('deleteSafetyUserForm<?= $user['id'] ?>');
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
                            const modal = bootstrap.Modal.getInstance(document.getElementById('deleteSafetyUserModal<?= $user['id'] ?>'));
                            if (modal) modal.hide();
                            showToast(data.message || "Safety user deleted successfully!");
                            setTimeout(() => {
                                window.location.replace(window.location.href.split('?')[0]);
                            }, 1700);
                        } else {
                            showToast(data.message || "Failed to delete safety user.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>