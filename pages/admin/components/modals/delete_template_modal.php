<div class="modal fade" id="deleteTemplateConfirmModal" tabindex="-1" aria-labelledby="deleteTemplateConfirmLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteTemplateConfirmLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to permanently delete this template?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteTemplateBtn">Delete</button>
            </div>
        </div>
    </div>
</div>
<form id="deleteTemplateForm" style="display:none;">
    <input type="hidden" name="id" id="deleteTemplateId">
    <input type="hidden" name="action" value="delete_template">
</form>