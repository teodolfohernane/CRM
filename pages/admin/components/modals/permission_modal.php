<div class="modal fade" id="permissionsModal" tabindex="-1" aria-labelledby="permissionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <form id="permissionsForm" method="POST" action="process/process_permission.php">
            <input type="hidden" name="user_id" id="permUserId">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="permissionsModalLabel">User Permissions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="permUserName" class="fw-bold mb-3"></div>
                    <div id="permModuleAccessSection" style="display:none;">
                        <div class="row" id="permAdminModules" style="display:none;">
                            <?php $section_prefix = 'perm-';
                            include __DIR__ . '/../modules/admin_modules.php'; ?>
                        </div>
                        <div class="row" id="permAccountingModules" style="display:none;">
                            <?php $section_prefix = 'perm-';
                            include __DIR__ . '/../modules/accounting_modules.php'; ?>
                        </div>
                        <div class="row" id="permDispatchModules" style="display:none;">
                            <?php $section_prefix = 'perm-';
                            include __DIR__ . '/../modules/dispatch_modules.php'; ?>
                        </div>
                        <div class="row" id="permDriverModules" style="display:none;">
                            <?php $section_prefix = 'perm-';
                            include __DIR__ . '/../modules/driver_modules.php'; ?>
                        </div>
                        <div class="row" id="permSafetyModules" style="display:none;">
                            <?php $section_prefix = 'perm-';
                            include __DIR__ . '/../modules/safety_modules.php'; ?>
                        </div>
                        <div class="row" id="permSalesModules" style="display:none;">
                            <?php $section_prefix = 'perm-';
                            include __DIR__ . '/../modules/sales_modules.php'; ?>
                        </div>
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