<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog ">
        <form id="editUserForm" method="POST" action="process/process_user.php" autocomplete="off">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id" id="editUserId">
            <div class="modal-content">
                <div class="modal-header bg-secondary text-white">
                    <h5 class="modal-title" id="editUserModalLabel"><i class="fas fa-user-edit me-2"></i>Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="name" id="editName">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">User Role</label>
                        <select class="form-select" name="user_type" id="editUserType">
                            <option value="">Select Role</option>
                            <?php foreach ($user_roles as $key => $role): ?>
                                <?php if ($key === 'super_admin'):
                                    $can_manage_super_admin = (isset($_SESSION['user_type'], $_SESSION['source']) && $_SESSION['user_type'] === 'super_admin' && $_SESSION['source'] === 'tbladmin');
                                    if (!$can_manage_super_admin) { continue; }
                                endif; ?>
                                <option value="<?php echo $key; ?>"><?php echo $role; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="editCompanyGroup" style="display:none;">
                        <label class="form-label">Company</label>
                        <input type="text" class="form-control" name="company" id="editCompany"
                            placeholder="Enter company name">
                    </div>
                    <div class="mb-3" id="editDepartmentGroup" style="display:none;">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="department" id="editDepartmentSelect">
                            <option value="">--Select Department--</option>
                            <option value="safety">Safety</option>
                            <option value="dispatch">Dispatch</option>
                            <option value="accounting">Accounting</option>
                            <option value="sales">Sales & Marketing</option>
                            <option value="it">IT</option>
                        </select>
                    </div>
                    <div class="mb-3" id="editRoleTypeGroup" style="display:none;">
                        <label class="form-label">Driver Type</label>
                        <select class="form-select" name="role_type" id="editRoleTypeSelect">
                            <option value="">--Select Role Type--</option>
                            <option value="fleet_owner">Fleet Owner</option>
                            <option value="franchise">Franchise</option>
                            <option value="driver_operator">Driver Operator</option>
                            <!-- Add more types as needed -->
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Birthdate</label>
                        <input type="date" class="form-control" name="birthdate" id="editBirthdate">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" id="editEmail">
                    </div>
                    <div class="mb-3 form-password-toggle">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" id="editPassword">
                        <span class="toggle-password" onclick="togglePassword('editPassword', this)"><i
                                class="fas fa-eye"></i></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const editUserForm = document.getElementById('editUserForm');
        if (editUserForm) {
            editUserForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(editUserForm);
                formData.append('action', 'update');
                fetch('process/process_user.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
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
                            // Close the modal
                            const editModal = bootstrap.Modal.getInstance(document.getElementById('editUserModal'));
                            if (editModal) editModal.hide();

                            showToast(data.message || "User updated successfully!");
                            setTimeout(() => {
                                window.location.replace(window.location.href.split('?')[0]);
                            }, 1700);
                        } else {
                            showToast(data.message || "Failed to update user.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>