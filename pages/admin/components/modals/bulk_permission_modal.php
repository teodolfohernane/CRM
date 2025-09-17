<!-- Bulk Permission Modal -->
<div class="modal fade" id="bulkPermissionModal" tabindex="-1" aria-labelledby="bulkPermissionModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl">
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

                    <div id="bulkModuleAccessSection" style="display:none;">
                        <div class="row" id="bulkAdminModules" style="display:none;">
                            <?php $section_prefix = 'bulk-';
                            include __DIR__ . '/../modules/admin_modules.php'; ?>
                        </div>
                        <div class="row" id="bulkAccountingModules" style="display:none;">
                            <?php $section_prefix = 'bulk-';
                            include __DIR__ . '/../modules/accounting_modules.php'; ?>
                        </div>
                        <div class="row" id="bulkDispatchModules" style="display:none;">
                            <?php $section_prefix = 'bulk-';
                            include __DIR__ . '/../modules/dispatch_modules.php'; ?>
                        </div>
                        <div class="row" id="bulkDriverModules" style="display:none;">
                            <?php $section_prefix = 'bulk-';
                            include __DIR__ . '/../modules/driver_modules.php'; ?>
                        </div>
                        <div class="row" id="bulkSafetyModules" style="display:none;">
                            <?php $section_prefix = 'bulk-';
                            include __DIR__ . '/../modules/safety_modules.php'; ?>
                        </div>
                        <div class="row" id="bulkSalesModules" style="display:none;">
                            <?php $section_prefix = 'bulk-';
                            include __DIR__ . '/../modules/sales_modules.php'; ?>
                        </div>
                    </div>

                    <div class="text-muted small mt-2">All users in the selected role will have these permissions set.
                    </div>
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