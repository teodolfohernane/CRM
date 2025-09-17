<div class="row">
    <div class="col-12 mb-2">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="select-all-safety"
                onclick="toggleSelectAllModule('safety')">
            <label class="form-check-label fw-bold" for="select-all-safety">
                Select All
            </label>
        </div>
    </div>
    <div class="col-6">
        <!-- Main Navigation -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.dashboard]"
                id="perm-module-dashboard-safety">
            <label class="form-check-label" for="perm-module-dashboard-safety">
                <i class="fas fa-home me-1"></i> Dashboard
            </label>
        </div>
        <!-- Safety Compliance -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.safety_compliance]"
                id="perm-module-safetycompliance-safety">
            <label class="form-check-label" for="perm-module-safetycompliance-safety">
                <i class="fas fa-shield-alt me-1"></i> Safety Compliance
            </label>
        </div>
        <!-- Claims -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.claims]"
                id="perm-module-claims-safety">
            <label class="form-check-label" for="perm-module-claims-safety">
                <i class="fas fa-file-alt me-1"></i> Claims
            </label>
        </div>
        <!-- Maintenance -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.maintenance]"
                id="perm-module-maintenance-safety">
            <label class="form-check-label" for="perm-module-maintenance-safety">
                <i class="fas fa-tools me-1"></i> Maintenance
            </label>
        </div>
    </div>
    <div class="col-6">
        <!-- Communication -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.announcement]"
                id="perm-module-announcement-safety">
            <label class="form-check-label" for="perm-module-announcement-safety">
                <i class="fas fa-bullhorn me-1"></i> Announcement
            </label>
        </div>
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.messages]"
                id="perm-module-messages-safety">
            <label class="form-check-label" for="perm-module-messages-safety">
                <i class="fas fa-comment-dots me-1"></i> Messaging
            </label>
        </div>
        <!-- Management -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.project_management]"
                id="perm-module-projectmanagement-safety">
            <label class="form-check-label" for="perm-module-projectmanagement-safety">
                <i class="fas fa-tasks me-1"></i> Project Management
            </label>
        </div>
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.schedule]"
                id="perm-module-schedule-safety">
            <label class="form-check-label" for="perm-module-schedule-safety">
                <i class="fas fa-calendar-alt me-1"></i> My Schedule
            </label>
        </div>
        <!-- Reminders -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.notes_reminders]"
                id="perm-module-notesreminders-safety">
            <label class="form-check-label" for="perm-module-notesreminders-safety">
                <i class="fas fa-sticky-note me-1"></i> Notes & Reminders
            </label>
        </div>
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.renewals]"
                id="perm-module-renewals-safety">
            <label class="form-check-label" for="perm-module-renewals-safety">
                <i class="fas fa-sync-alt me-1"></i> Renewals
            </label>
        </div>
    </div>
</div>