<div class="modal fade" id="editDriverUserModal<?= $user['id'] ?>" tabindex="-1"
    aria-labelledby="editDriverUserModalLabel<?= $user['id'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="process/process_driver_user.php">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="editDriverUserModalLabel<?= $user['id'] ?>">Edit Driver</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="name"
                            value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Birthdate</label>
                        <input type="date" class="form-control" name="birthdate"
                            value="<?= htmlspecialchars($user['birthdate']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email"
                            value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Company</label>
                        <input type="text" class="form-control" name="company"
                            value="<?= htmlspecialchars($user['company']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role Type</label>
                        <select class="form-select" name="role_type" required>
                            <option value="">Select Role Type</option>
                            <option value="fleet_owner" <?= $user['role_type'] === 'fleet_owner' ? 'selected' : '' ?>>Fleet
                                Owner</option>
                            <option value="franchise" <?= $user['role_type'] === 'franchise' ? 'selected' : '' ?>>Franchise
                            </option>
                            <option value="driver_operator" <?= $user['role_type'] === 'driver_operator' ? 'selected' : '' ?>>Driver Operator</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <small>(leave blank to keep current)</small></label>
                        <input type="password" class="form-control" name="password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>