<div class="modal fade" id="deleteUserConfirmModal" tabindex="-1" aria-labelledby="deleteUserConfirmLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteUserConfirmLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to permanently delete this user?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteUserBtn">Delete</button>
            </div>
        </div>
    </div>
</div>


<form id="deleteUserForm" style="display:none;">
    <input type="hidden" name="user_id" id="deleteUserId">
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        document.getElementById('confirmDeleteUserBtn').addEventListener('click', function () {
            document.getElementById('deleteUserForm').dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        });

        const deleteUserForm = document.getElementById('deleteUserForm');
        if (deleteUserForm) {
            deleteUserForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(deleteUserForm);
                formData.append('action', 'delete');
                fetch('process/process_user.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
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
                            const deleteModal = bootstrap.Modal.getInstance(document.getElementById('deleteUserConfirmModal'));
                            if (deleteModal) deleteModal.hide();

                            showToast(data.message || "User deleted successfully!");
                            setTimeout(() => {
                                window.location.replace(window.location.href.split('?')[0]);
                            }, 1700);
                        } else {
                            showToast(data.message || "Failed to delete user.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>