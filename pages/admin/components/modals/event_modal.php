<div class="modal fade" id="availabilityModal" tabindex="-1" aria-labelledby="availabilityModalLabel"
    aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content shadow">
            <div class="modal-header border-b-0 flex-column align-items-start">
                <h5 class="modal-title fw-bold text-primary" id="availabilityModalLabel">Set Schedule</h5>
                <button type="button" class="btn-close position-absolute end-0 top-0 m-3" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="creatorInfo" class="d-none">
                    <img id="creatorAvatar" src="" alt="Creator Avatar">
                    <span id="creatorName"></span>
                </div>
                <form id="availabilityForm">
                    <input type="hidden" id="eventId" value="">
                    <div class="mb-3">
                        <label for="availabilityTitle" class="form-label fw-medium text-secondary">Title</label>
                        <input type="text" class="form-control" id="availabilityTitle"
                            placeholder="e.g., Daily Standup">
                    </div>
                    <div class="d-none" id="eventThemeSection">
                        <label class="form-label fw-medium text-secondary">Add Event Theme</label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="hidden" id="event_bg_gradient" class="form-control hidden"
                                placeholder="No theme selected" readonly>
                            <button type="button" id="openThemeModalBtn" class="btn btn-outline-secondary"
                                title="Choose Theme">
                                <i class="fa fa-plus"></i </button>
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="allDay" checked>
                        <label class="form-check-label" for="allDay">All day</label>
                    </div>
                    <div class="mb-3 row" id="timeFields" style="display:none;">
                        <div class="col">
                            <label class="form-label">Start Time</label>
                            <input type="time" class="form-control" id="startTime">
                        </div>
                        <div class="col">
                            <label class="form-label">End Time</label>
                            <input type="time" class="form-control" id="endTime">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Date</label>
                        <input type="date" class="form-control" id="selectedDate" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary mb-3">Assigned Users:</label>
                        <div class="d-flex align-items-center gap-2 mb-2" id="assignedUsersPreview"></div>
                        <button type="button" id="openUserModalBtn" class="btn btn-outline-secondary"
                            title="Assign Users">
                            <i class="fa fa-plus"></i>
                        </button>
                        <input type="hidden" id="assignedUsersInput" name="assigned_users">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100" id="saveBtn">Save</button>
                        <button type="button" class="btn btn-danger w-100 d-none" id="deleteBtn">Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>