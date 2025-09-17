<div class="modal fade" id="addDriverUserModal" tabindex="-1" aria-labelledby="addDriverUserModalLabel"
    aria-hidden="true">
    <div class="modal-dialog">
        <form id="addDriverUserForm" method="POST" autocomplete="off" novalidate>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="user_type" value="driver">
            <input type="hidden" name="department" value="drivers">
            <div class="modal-content short-modal">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="addDriverUserModalLabel">
                        <i class="fas fa-user-plus me-2"></i>Add Driver
                    </h5>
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
                    <div class="mb-3">
                        <label class="form-label">Company</label>
                        <input type="text" class="form-control" name="company" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role Type</label>
                        <select class="form-select" name="role_type" required>
                            <option value="">Select Role Type</option>
                            <option value="fleet_owner">Fleet Owner</option>
                            <option value="franchise">Franchise</option>
                            <option value="driver_operator">Driver Operator</option>
                        </select>
                    </div>
                    <div class="mb-3 form-password-toggle" style="position: relative;">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" id="driverUserPassword" required>
                        <span class="toggle-password" onclick="togglePassword('driverUserPassword', this)"
                            style="position: absolute; right: 10px; top: 38px; cursor: pointer;">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Driver</button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const addDriverUserForm = document.getElementById('addDriverUserForm');
        if (addDriverUserForm) {
            addDriverUserForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(addDriverUserForm);
                formData.append('action', 'add');
                fetch('process/process_driver_user.php', {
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
                            const modal = bootstrap.Modal.getInstance(document.getElementById('addDriverUserModal'));
                            if (modal) modal.hide();
                            showToast(data.message || "Driver created successfully!");
                            setTimeout(() => {
                                window.location.replace(window.location.href.split('?')[0]);
                            }, 1700);
                        } else {
                            showToast(data.message || "Failed to create driver.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>