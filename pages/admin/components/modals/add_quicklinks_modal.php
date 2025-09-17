<div class="modal fade" id="addIntegrationModal" tabindex="-1" aria-labelledby="addIntegrationModalLabel"
    aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="process/process_add_integration.php" enctype="multipart/form-data"
            autocomplete="off">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addIntegrationModalLabel">Add New Quicklinks</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="integrationName" class="form-label">Name</label>
                        <input type="text" class="form-control" id="integrationName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="integrationDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="integrationDescription" name="description" rows="2"
                            required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="integrationLink" class="form-label">Website Link</label>
                        <input type="url" class="form-control" id="integrationLink" name="link"
                            placeholder="https://example.com" required>
                    </div>
                    <div class="mb-3">
                        <label for="integrationImage" class="form-label">Image</label>
                        <input class="form-control" type="file" id="integrationImage" name="image" accept="image/*"
                            required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Integration</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('#addIntegrationModal form');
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
                        const modal = bootstrap.Modal.getInstance(document.getElementById('addIntegrationModal'));
                        if (modal) modal.hide();
                        showToast(data.message || "Integration added!");
                        setTimeout(() => { location.reload(); }, 1500);
                    } else {
                        showToast(data.message || "Failed to add integration.", "error");
                    }
                })
                .catch(err => {
                    showToast("Something went wrong: " + err, "error");
                });
        });
    });
</script>