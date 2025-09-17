<div class="modal fade" id="editQuicklinkModal" tabindex="-1" aria-labelledby="editQuicklinkModalLabel"
    aria-hidden="true">
    <div class="modal-dialog">
        <form id="editQuicklinkForm" method="POST" action="process/process_edit_quicklink.php"
            enctype="multipart/form-data">
            <input type="hidden" name="id" id="editQuicklinkId">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editQuicklinkModalLabel">Edit Quicklink</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editQuicklinkName" class="form-label">Name</label>
                        <input type="text" class="form-control" id="editQuicklinkName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="editQuicklinkDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="editQuicklinkDescription" name="description" rows="2"
                            required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="editQuicklinkLink" class="form-label">Website Link</label>
                        <input type="url" class="form-control" id="editQuicklinkLink" name="link" required>
                    </div>
                    <div class="mb-3">
                        <label for="editQuicklinkImage" class="form-label">Image</label>
                        <input class="form-control" type="file" id="editQuicklinkImage" name="image" accept="image/*">
                        <img id="editQuicklinkPreview" src="" alt="Preview" style="width:80px;margin-top:10px;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" id="deleteQuicklinkBtn" data-bs-toggle="modal"
                        data-bs-target="#deleteQuicklinkConfirmModal">Delete</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Edit Quicklink AJAX + Toast
        const editForm = document.getElementById('editQuicklinkForm');
        if (editForm) {
            editForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(editForm);
                fetch(editForm.getAttribute('action'), {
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
                            const modal = bootstrap.Modal.getInstance(document.getElementById('editQuicklinkModal'));
                            if (modal) modal.hide();
                            showToast(data.message || "Quicklink updated!");
                            setTimeout(() => { location.reload(); }, 1500);
                        } else {
                            showToast(data.message || "Failed to update quicklink.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>