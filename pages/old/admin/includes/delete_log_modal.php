<div class="modal fade" id="deleteLogModal<?php echo $log['id']; ?>" tabindex="-1"
    aria-labelledby="deleteLogModalLabel<?php echo $log['id']; ?>" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="process/process_user_log.php">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="log_id" value="<?php echo $log['id']; ?>">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteLogModalLabel<?php echo $log['id']; ?>">
                        Delete Log</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this log entry?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </div>
        </form>
    </div>
</div>