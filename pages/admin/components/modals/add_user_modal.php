<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <form id="newUserForm" method="POST" autocomplete="off" novalidate>
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header text-white">
                    <h5 class="modal-title" id="addUserModalLabel"><i class="fas fa-user-plus me-2"></i>Add
                        User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Birthdate</label>
                        <input type="date" class="form-control" name="birthdate" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3 form-password-toggle" style="position: relative;">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" id="newUserPassword" required>
                        <span class="toggle-password" onclick="togglePassword('newUserPassword', this)"
                            style="position: absolute; right: 10px; top: 38px; cursor: pointer;">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">User Role</label>
                        <select class="form-select" name="user_type" id="addUserTypeSelect" required>
                            <option value="">--Select User Role--</option>
                            <?php foreach ($user_roles as $key => $role): ?>
                                <?php if ($key === 'super_admin'):
                                    $can_manage_super_admin = (isset($_SESSION['user_type'], $_SESSION['source']) && $_SESSION['user_type'] === 'super_admin' && $_SESSION['source'] === 'tbladmin');
                                    if (!$can_manage_super_admin) { continue; }
                                endif; ?>
                                <option value="<?php echo $key; ?>"><?php echo $role; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="addCompanyGroup" style="display:none;">
                        <label class="form-label">Company</label>
                        <input type="text" class="form-control" name="company" id="addCompany"
                            placeholder="Enter company name">
                    </div>
                    <div class="mb-3" id="addDepartmentGroup" style="display:none;">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="department" id="addDepartmentSelect">
                            <option value="">--Select Department--</option>
                            <option value="safety">Safety</option>
                            <option value="dispatch">Dispatch</option>
                            <option value="accounting">Accounting</option>
                            <option value="sales">Sales & Marketing</option>
                            <option value="it">IT</option>
                        </select>
                    </div>

                    <div class="mb-3" id="roleTypeGroup" style="display:none;">
                        <label class="form-label">Driver Type</label>
                        <select class="form-select" name="role_type" id="roleTypeSelect">
                            <option value="">--Select Role Type--</option>
                            <option value="fleet_owner">Fleet Owner</option>
                            <option value="franchise">Franchise</option>
                            <option value="driver_operator">Driver Operator</option>
                            <!-- Add more types as needed -->
                        </select>
                    </div>
                    <div id="addModuleAccessSection" style="display:none;">
                        <div class="card mb-3">
                            <div class="card-header bg-light border-bottom">
                                <span class="fw-bold" style="font-size:1.1em;">User Permissions</span>
                            </div>
                            <div class="card-body pt-3 pb-1">
                                <div class="row" id="addAdminModules" style="display:none;">
                                    <?php $section_prefix = 'adduser-';
                                    include __DIR__ . '/../modules/admin_modules.php'; ?>
                                </div>
                                <div class="row" id="addAccountingModules" style="display:none;">
                                    <?php $section_prefix = 'adduser-';
                                    include __DIR__ . '/../modules/accounting_modules.php'; ?>
                                </div>
                                <div class="row" id="addDispatchModules" style="display:none;">
                                    <?php $section_prefix = 'adduser-';
                                    include __DIR__ . '/../modules/dispatch_modules.php'; ?>
                                </div>
                                <div class="row" id="addDriverModules" style="display:none;">
                                    <?php $section_prefix = 'adduser-';
                                    include __DIR__ . '/../modules/driver_modules.php'; ?>
                                </div>
                                <div class="row" id="addSafetyModules" style="display:none;">
                                    <?php $section_prefix = 'adduser-';
                                    include __DIR__ . '/../modules/safety_modules.php'; ?>
                                </div>
                                <div class="row" id="addSalesModules" style="display:none;">
                                    <?php $section_prefix = 'adduser-';
                                    include __DIR__ . '/../modules/sales_modules.php'; ?>
                                </div>
                                <div class="row" id="addItModules" style="display:none;">
                                    <?php $section_prefix = 'adduser-';
                                    include __DIR__ . '/../modules/it_modules.php'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save New User</button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const newUserForm = document.getElementById('newUserForm');
        if (newUserForm) {
            newUserForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(newUserForm);

                fetch('process/process_user.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(async r => {
                    let data;
                    let text;
                    try {
                        text = await r.text();
                        data = JSON.parse(text);
                    } catch (err) {
                        showToast("Server error: " + (text || err), "error");
                        return;
                    }
                    if (data && data.status === 'success') {
                        const addUserModal = bootstrap.Modal.getInstance(document.getElementById('addUserModal'));
                        if (addUserModal) addUserModal.hide();

                        showToast(data.message || "User created successfully!");
                        setTimeout(() => {
                            window.location.replace(window.location.href.split('?')[0]);
                        }, 1700);
                    } else if (data && data.status === 'error') {
                        showToast(data.message || "Failed to create user.", "error");
                    } else {
                        showToast("Unexpected server response.", "error");
                    }
                })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>