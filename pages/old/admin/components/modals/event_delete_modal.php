<div class="modal fade" id="deleteScheduleConfirmModal" tabindex="-1" aria-labelledby="deleteScheduleConfirmLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteScheduleConfirmLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to permanently delete this schedule?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteScheduleBtn">Delete</button>
            </div>
        </div>
    </div>
</div>
<form id="deleteScheduleForm" style="display:none;">
    <input type="hidden" name="schedule_id" id="deleteScheduleId">
</form>