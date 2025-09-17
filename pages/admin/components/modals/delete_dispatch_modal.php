<!-- Delete Modal -->
<div class="modal fade" id="deleteDispatchUserModal<?= $user['id'] ?>" tabindex="-1"
    aria-labelledby="deleteDispatchUserModalLabel<?= $user['id'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="process/process_dispatch_user.php">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteDispatchUserModalLabel<?= $user['id'] ?>">Delete
                        Dispatch User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete
                    <strong><?= ucwords(strtolower(htmlspecialchars($user['name']))) ?></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </div>
        </form>
    </div>
</div>