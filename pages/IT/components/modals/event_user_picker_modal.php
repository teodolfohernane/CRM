<div class="modal fade" id="userPickerModal" tabindex="-1" aria-labelledby="userPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow">
            <div class="modal-header">
                <h5 class="modal-title" id="userPickerModalLabel">Assign Users</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <select id="userTypeFilterModal" class="form-select mb-2">
                    <option value="" selected>--Select A User Type--</option>
                    <option value="all">All</option>
                    <option value="admin">Admin</option>
                    <option value="driver">Driver</option>
                    <option value="accounting">Accounting</option>
                    <option value="dispatch">Dispatch</option>
                    <option value="safety">Safety</option>
                </select>
                <input type="text" id="userSearchInputModal" class="form-control mb-2" placeholder="Search user...">
                <div id="userSelectListModal"
                    style="max-height:300px;overflow-y:auto; border:1px solid #eee; border-radius:6px; padding:8px; background:#fafbfc;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="applyUserBtn" class="btn btn-primary">Apply</button>
            </div>
        </div>
    </div>
</div>