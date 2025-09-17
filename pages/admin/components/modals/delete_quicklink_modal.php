<!-- Delete Quicklink Confirmation Modal -->
<div class="modal fade" id="deleteQuicklinkConfirmModal" tabindex="-1" aria-labelledby="deleteQuicklinkConfirmLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteQuicklinkConfirmLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to permanently delete this quicklink?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteQuicklinkBtn">Delete</button>
            </div>
        </div>
    </div>
</div>
<form id="deleteQuicklinkForm" style="display:none;">
    <input type="hidden" name="id" id="deleteQuicklinkFormId">
    <input type="hidden" name="action" value="delete_quicklink">
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('confirmDeleteQuicklinkBtn').addEventListener('click', function () {
            document.getElementById('deleteQuicklinkForm').dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        });
        document.getElementById('deleteQuicklinkBtn').addEventListener('click', function () {
            // Set the ID from the edit modal's hidden input to the delete form's hidden input
            document.getElementById('deleteQuicklinkFormId').value = document.getElementById('editQuicklinkId').value;
        });

        const deleteQuicklinkForm = document.getElementById('deleteQuicklinkForm');
        if (deleteQuicklinkForm) {
            deleteQuicklinkForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(deleteQuicklinkForm);
                fetch('process/process_delete_quicklink.php', {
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
                        if (data.success) {
                            const deleteModal = bootstrap.Modal.getInstance(document.getElementById('deleteQuicklinkConfirmModal'));
                            if (deleteModal) deleteModal.hide();
                            showToast(data.message || "Quicklink deleted!");
                            setTimeout(() => { location.reload(); }, 1500);
                        } else {
                            showToast(data.message || "Failed to delete quicklink.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>