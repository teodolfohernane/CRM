<div class="modal fade" id="addAnnouncementModal" tabindex="-1" aria-labelledby="addAnnouncementModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-lg-custom modal-dialog-centered">
        <div class="modal-content">
            <form action="process/process_announcement.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
                <div class="modal-header">
                    <h5 class="modal-title" id="addAnnouncementModalLabel">Add New Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Title <span class="text-muted">(max 30
                                chars)</span></label>
                        <input type="text" name="title" class="form-control" required maxlength="30" id="add-title">
                        <div class="form-text">
                            <span id="add-title-count">0</span>/30 characters
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Details <span class="text-muted">(max 1000
                                chars)</span></label>
                        <textarea name="details" class="form-control" rows="3" required maxlength="1000"
                            id="add-details"></textarea>
                        <div class="form-text">
                            <span id="add-details-count">0</span>/1000 characters
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Image</label>
                        <input type="file" name="image" class="form-control"
                            accept="image/png, image/jpeg, image/jpg, image/gif, image/webp">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select name="department" class="form-select">
                            <option value="">-- All Departments --</option>
                            <option value="safety" <?php if ($a['department'] == 'safety')
                                echo 'selected'; ?>>Safety</option>
                            <option value="dispatch" <?php if ($a['department'] == 'dispatch')
                                echo 'selected'; ?>>Dispatch</option>
                            <option value="accounting" <?php if ($a['department'] == 'accounting')
                                echo 'selected'; ?>>Accounting</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">User Role</label>
                        <select name="user_type" class="form-select">
                            <option value="">-- All Roles --</option>
                            <option value="safety" <?php if (!empty($a['user_type']) && $a['user_type'] == 'safety')
                                echo 'selected'; ?>>Safety</option>
                            <option value="dispatch" <?php if (!empty($a['user_type']) && $a['user_type'] == 'dispatch')
                                echo 'selected'; ?>>Dispatch</option>
                            <option value="accounting" <?php if (!empty($a['user_type']) && $a['user_type'] == 'accounting')
                                echo 'selected'; ?>>Accounting</option>
                            <option value="driver" <?php if (!empty($a['user_type']) && $a['user_type'] == 'driver')
                                echo 'selected'; ?>>Driver</option>
                            <option value="admin" <?php if (!empty($a['user_type']) && $a['user_type'] == 'admin')
                                echo 'selected'; ?>>Admin</option>
                        </select>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Announcement</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('#addAnnouncementModal form');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(form);
            fetch(form.getAttribute('action'), {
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
                        const modal = bootstrap.Modal.getInstance(document.getElementById('addAnnouncementModal'));
                        if (modal) modal.hide();
                        showToast(data.message || "Announcement added!");
                        setTimeout(() => { location.reload(); }, 1500);
                    } else {
                        showToast(data.message || "Failed to add announcement.", "error");
                    }
                })
                .catch(() => {
                    showToast("Something went wrong.", "error");
                });
        });

        function initAddAnnouncementLiveCount() {
            var titleInput = document.getElementById('add-title');
            var titleCount = document.getElementById('add-title-count');
            var detailsInput = document.getElementById('add-details');
            var detailsCount = document.getElementById('add-details-count');

            if (titleInput && titleCount) {
                titleInput.addEventListener('input', function () {
                    if (this.value.length > 30) {
                        this.value = this.value.slice(0, 30);
                    }
                    titleCount.textContent = this.value.length;
                    titleCount.style.color = this.value.length === 30 ? 'red' : '';
                });
                // Set initial count
                titleCount.textContent = titleInput.value.length;
                titleCount.style.color = titleInput.value.length === 30 ? 'red' : '';
            }
            if (detailsInput && detailsCount) {
                detailsInput.addEventListener('input', function () {
                    if (this.value.length > 1000) {
                        this.value = this.value.slice(0, 1000);
                    }
                    detailsCount.textContent = this.value.length;
                    detailsCount.style.color = this.value.length === 1000 ? 'red' : '';
                });
                // Set initial count
                detailsCount.textContent = detailsInput.value.length;
                detailsCount.style.color = detailsInput.value.length === 1000 ? 'red' : '';
            }
        }

        // Initialize when modal is shown
        var addAnnouncementModal = document.getElementById('addAnnouncementModal');
        if (addAnnouncementModal) {
            addAnnouncementModal.addEventListener('shown.bs.modal', function () {
                initAddAnnouncementLiveCount();
            });
        }
        initAddAnnouncementLiveCount();
    });
</script>