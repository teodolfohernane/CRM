<!-- Permissions Modal -->
<div class="modal fade" id="permissionsModal" tabindex="-1" aria-labelledby="permissionsModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form id="permissionsForm" method="POST" action="process/process_permission.php">
            <input type="hidden" name="user_id" id="permUserId">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="permissionsModalLabel">User Permissions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="permUserName" class="fw-bold mb-3"></div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[general_view.view]"
                            id="perm-general-view">
                        <label class="form-check-label" for="perm-general-view">Can View</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[general_update.update]"
                            id="perm-general-update">
                        <label class="form-check-label" for="perm-general-update">Can Update</label>
                    </div>
                    <div id="moduleAccessSection" style="display:none;">
                        <hr>
                        <div class="mb-2 fw-bold">Module Access</div>
                        <div id="accountingModules" style="display: none;">
                            <?php include_once __DIR__ . '/../modules/accounting_mods.php'; ?>
                        </div>
                        <div id="dispatchModules" style="display:none;">
                            <?php include_once __DIR__ . '/../modules/dispatch_mods.php'; ?>
                        </div>
                        <div id="driverModules" style="display:none;">
                            <?php include_once __DIR__ . '/../modules/driver_mods.php'; ?>
                        </div>
                        <div id="adminModules" style="display:none;">
                            <?php include __DIR__ . '/../modules/admin_mods.php'; ?>
                        </div>
                        <div id="safetyModules" style="display:none;">
                            <?php include 'components/modules/safety_mods.php'; ?>
                        </div>
                        <div id="bulkSafetyModules" style="display:none;">
                            <?php include 'components/modules/bulk_safety_mods.php'; ?>
                        </div>
                        <div class="text-muted small mb-2">Other Permissions</div>
                        <div class="form-check disabled">
                            <input class="form-check-input" type="checkbox" disabled>
                            <label class="form-check-label">
                                Coming Soon...
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </div>
        </form>
    </div>
</div>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const permissionsForm = document.getElementById('permissionsForm');
        if (permissionsForm) {
            permissionsForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(permissionsForm);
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
                            const modal = bootstrap.Modal.getInstance(document.getElementById('permissionsModal'));
                            if (modal) modal.hide();
                            showToast(data.message || "Permissions saved!");
                            setTimeout(() => {
                                window.location.reload();
                            }, 1500);
                        } else {
                            showToast(data.message || "Failed to save permissions.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>