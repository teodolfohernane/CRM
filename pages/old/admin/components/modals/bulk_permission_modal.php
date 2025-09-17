<!-- Bulk Permission Modal -->
<div class="modal fade" id="bulkPermissionModal" tabindex="-1" aria-labelledby="bulkPermissionModalLabel"
    aria-hidden="true">
    <div class="modal-dialog">
        <form id="bulkPermissionForm" method="POST" action="process/process_permission.php">
            <input type="hidden" name="bulk" value="1">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkPermissionModalLabel">Set Permissions for
                        User Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">User Type</label>
                        <select class="form-select" name="user_type" id="bulkUserType">
                            <option value="">-- Select User Type --</option>
                            <?php foreach ($user_roles as $key => $role): ?>
                                <option value="<?php echo e($key); ?>"><?php echo e($role); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-text mb-3">You can select a user role. Company selection is not available for bulk
                        permissions.</div>
                    <div class="mb-2 fw-bold">Permissions to Apply:</div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[general.view]"
                            id="bulk-perm-view">
                        <label class="form-check-label" for="bulk-perm-view">Can View</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[general.update]"
                            id="bulk-perm-update">
                        <label class="form-check-label" for="bulk-perm-update">Can Update</label>
                    </div>
                    <div id="bulkModuleAccessSection" style="display:none;">
                        <hr>
                        <div class="mb-2 fw-bold">Module Access</div>
                        <?php include __DIR__ . '/../modules/bulk_accounting_mods.php'; ?>
                        <?php include __DIR__ . '/../modules/bulk_dispatch_mods.php'; ?>
                        <?php include __DIR__ . '/../modules/bulk_driver_mods.php'; ?>
                        <?php include __DIR__ . '/../modules/bulk_admin_mods.php'; ?>
                    </div>
                    <div class="text-muted small mt-2">All users in the selected role will
                        have these permissions set.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Apply Permissions</button>
                </div>
            </div>
        </form>
    </div>
</div>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const bulkPermissionForm = document.getElementById('bulkPermissionForm');
        if (bulkPermissionForm) {
            bulkPermissionForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(bulkPermissionForm);
                fetch('process/process_permission.php', {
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
                            const modal = bootstrap.Modal.getInstance(document.getElementById('bulkPermissionModal'));
                            if (modal) modal.hide();
                            showToast(data.message || "Permissions applied successfully!");
                            setTimeout(() => {
                                window.location.reload();
                            }, 1500);
                        } else {
                            showToast(data.message || "Failed to apply permissions.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>