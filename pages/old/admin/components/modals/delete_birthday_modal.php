<div class="modal fade" id="deleteBirthdayConfirmModal" tabindex="-1" aria-labelledby="deleteBirthdayConfirmLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteBirthdayConfirmLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to permanently delete this birthday greeting?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBirthdayBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<form id="deleteBirthdayForm" style="display:none;">
    <input type="hidden" name="id" id="deleteBirthdayId">
    <input type="hidden" name="action" value="delete_birthday">
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('confirmDeleteBirthdayBtn').addEventListener('click', function () {
            document.getElementById('deleteBirthdayForm').dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        });

        const deleteBirthdayForm = document.getElementById('deleteBirthdayForm');
        if (deleteBirthdayForm) {
            deleteBirthdayForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(deleteBirthdayForm);
                fetch('process/process_birthday.php', {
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
                            const deleteModal = bootstrap.Modal.getInstance(document.getElementById('deleteBirthdayConfirmModal'));
                            if (deleteModal) deleteModal.hide();
                            showToast(data.message || "Birthday greeting deleted!");
                            setTimeout(() => { location.reload(); }, 1500);
                        } else {
                            showToast(data.message || "Failed to delete greeting.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>