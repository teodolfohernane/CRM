<?php
$section_prefix = isset($section_prefix) ? $section_prefix : '';
if (!function_exists('render_permission_controls_safety')) {
    function render_permission_controls_safety($module_id, $section_prefix = '')
    {
        ?>
        <div class="module-permissions" id="<?php echo $section_prefix; ?>module-permissions-<?php echo $module_id; ?>"
            style="display:none; margin-left:2rem;">
            <div class="mb-1 fw-semibold text-secondary" style="font-size: 0.95em;">Sub-permissions:</div>
            <div class="form-check form-check-inline" title="Allow viewing this module">
                <input class="form-check-input" type="checkbox" name="permissions[modules][<?php echo $module_id; ?>-view]"
                    id="<?php echo $section_prefix; ?>perm-module-<?php echo $module_id; ?>-view">
                <label class="form-check-label"
                    for="<?php echo $section_prefix; ?>perm-module-<?php echo $module_id; ?>-view">View</label>
            </div>
            <div class="form-check form-check-inline" title="Allow updating this module">
                <input class="form-check-input" type="checkbox" name="permissions[modules][<?php echo $module_id; ?>-update]"
                    id="<?php echo $section_prefix; ?>perm-module-<?php echo $module_id; ?>-update">
                <label class="form-check-label"
                    for="<?php echo $section_prefix; ?>perm-module-<?php echo $module_id; ?>-update">Update</label>
            </div>
        </div>
        <?php
    }
}
?>

<div class="col-12">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="<?php echo $section_prefix; ?>select-all-safety"
            onclick="<?php echo rtrim($section_prefix, '-'); ?>ToggleSelectAllModules('SafetyModules', '<?php echo $section_prefix; ?>select-all-safety')">
        <label class="form-check-label fw-bold" for="<?php echo $section_prefix; ?>select-all-safety">
            Select All
        </label>
    </div>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Main</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dashboard-safety]"
            id="<?php echo $section_prefix; ?>perm-module-dashboard-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dashboard-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dashboard-safety">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
        </label>
    </div>
    <?php render_permission_controls_safety('dashboard-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][safetycompliance-safety]"
            id="<?php echo $section_prefix; ?>perm-module-safetycompliance-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('safetycompliance-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-safetycompliance-safety">
            <i class="bi bi-shield-check me-1"></i> Safety Compliance
        </label>
    </div>
    <?php render_permission_controls_safety('safetycompliance-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][claim-safety]"
            id="<?php echo $section_prefix; ?>perm-module-claim-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('claim-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-claim-safety">
            <i class="bi bi-file-earmark-text me-1"></i> Claims
        </label>
    </div>
    <?php render_permission_controls_safety('claim-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][maintenance-safety]"
            id="<?php echo $section_prefix; ?>perm-module-maintenance-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('maintenance-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-maintenance-safety">
            <i class="bi bi-tools me-1"></i> Maintenance
        </label>
    </div>
    <?php render_permission_controls_safety('maintenance-safety', $section_prefix); ?>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Driver</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][driverhiring-safety]"
            id="<?php echo $section_prefix; ?>perm-module-driverhiring-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('driverhiring-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-driverhiring-safety">
            <i class="bi bi-person-plus me-1"></i> Driver Hiring
        </label>
    </div>
    <?php render_permission_controls_safety('driverhiring-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][driverprofile-safety]"
            id="<?php echo $section_prefix; ?>perm-module-driverprofile-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('driverprofile-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-driverprofile-safety">
            <i class="bi bi-person-badge me-1"></i> Driver | Equipment
        </label>
    </div>
    <?php render_permission_controls_safety('driverprofile-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][drivertracking-safety]"
            id="<?php echo $section_prefix; ?>perm-module-drivertracking-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('drivertracking-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-drivertracking-safety">
            <i class="bi bi-geo-alt me-1"></i> Driver Tracking
        </label>
    </div>
    <?php render_permission_controls_safety('drivertracking-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][halloffame-safety]"
            id="<?php echo $section_prefix; ?>perm-module-halloffame-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('halloffame-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-halloffame-safety">
            <i class="bi bi-trophy me-1"></i> Hall of Fame
        </label>
    </div>
    <?php render_permission_controls_safety('halloffame-safety', $section_prefix); ?>

    <div class="fw-bold mt-3 mb-2">Communication</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][announcement-safety]"
            id="<?php echo $section_prefix; ?>perm-module-announcement-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('announcement-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-announcement-safety">
            <i class="bi bi-megaphone me-1"></i> Announcement
        </label>
    </div>
    <?php render_permission_controls_safety('announcement-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][messages-safety]"
            id="<?php echo $section_prefix; ?>perm-module-messages-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('messages-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-messages-safety">
            <i class="bi bi-chat-dots me-1"></i> Messaging
        </label>
    </div>
    <?php render_permission_controls_safety('messages-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][schedule-safety]"
            id="<?php echo $section_prefix; ?>perm-module-schedule-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('schedule-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-schedule-safety">
            <i class="bi bi-calendar-event me-1"></i> My Schedule
        </label>
    </div>
    <?php render_permission_controls_safety('schedule-safety', $section_prefix); ?>

    <div class="fw-bold mt-3 mb-2">Reminders</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][notesreminder-safety]"
            id="<?php echo $section_prefix; ?>perm-module-notesreminder-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('notesreminder-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-notesreminder-safety">
            <i class="bi bi-sticky me-1"></i> Notes & Reminders
        </label>
    </div>
    <?php render_permission_controls_safety('notesreminder-safety', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][renewals-safety]"
            id="<?php echo $section_prefix; ?>perm-module-renewals-safety"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('renewals-safety')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-renewals-safety">
            <i class="bi bi-alarm me-1"></i> Renewals
        </label>
    </div>
    <?php render_permission_controls_safety('renewals-safety', $section_prefix); ?>
</div>