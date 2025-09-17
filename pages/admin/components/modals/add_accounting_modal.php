<div class="modal fade" id="addAccountingUserModal" tabindex="-1" aria-labelledby="addAccountingUserModalLabel"
    aria-hidden="true">
    <div class="modal-dialog">
        <form id="addAccountingUserForm" method="POST" autocomplete="off" novalidate>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="user_type" value="accounting">
            <input type="hidden" name="department" value="accounting">
            <div class="modal-content short-modal">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="addAccountingUserModalLabel">
                        <i class="fas fa-user-plus me-2"></i>Add Accounting User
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
                    <div class="mb-3 form-password-toggle" style="position: relative;">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" id="accountingUserPassword"
                            required>
                        <span class="toggle-password" onclick="togglePassword('accountingUserPassword', this)"
                            style="position: absolute; right: 10px; top: 38px; cursor: pointer;">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Accounting User</button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const addAccountingUserForm = document.getElementById('addAccountingUserForm');
        if (addAccountingUserForm) {
            addAccountingUserForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(addAccountingUserForm);
                formData.append('action', 'add');
                fetch('process/process_accounting_user.php', {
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
                            const modal = bootstrap.Modal.getInstance(document.getElementById('addAccountingUserModal'));
                            if (modal) modal.hide();
                            showToast(data.message || "Accounting user created successfully!");
                            setTimeout(() => {
                                window.location.replace(window.location.href.split('?')[0]);
                            }, 1700);
                        } else {
                            showToast(data.message || "Failed to create accounting user.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>