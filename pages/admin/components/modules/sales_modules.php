<?php
$section_prefix = isset($section_prefix) ? $section_prefix : '';
if (!function_exists('render_permission_controls_sales')) {
    function render_permission_controls_sales($module_id, $section_prefix = '')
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
        <input class="form-check-input" type="checkbox" id="<?php echo $section_prefix; ?>select-all-sales"
            onclick="<?php echo rtrim($section_prefix, '-'); ?>ToggleSelectAllModules('SalesModules', '<?php echo $section_prefix; ?>select-all-sales')">
        <label class="form-check-label fw-bold" for="<?php echo $section_prefix; ?>select-all-sales">
            <i class="bi bi-check2-square me-1"></i> Select All
        </label>
    </div>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Main</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dashboard-sales]"
            id="<?php echo $section_prefix; ?>perm-module-dashboard-sales"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dashboard-sales')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dashboard-sales">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
        </label>
    </div>
    <?php render_permission_controls_sales('dashboard-sales', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][safetycompliance-sales]"
            id="<?php echo $section_prefix; ?>perm-module-safetycompliance-sales"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('safetycompliance-sales')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-safetycompliance-sales">
            <i class="bi bi-people me-1"></i> Recruitment
        </label>
    </div>
    <?php render_permission_controls_sales('safetycompliance-sales', $section_prefix); ?>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Personal</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][notesreminder-sales]"
            id="<?php echo $section_prefix; ?>perm-module-notesreminder-sales"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('notesreminder-sales')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-notesreminder-sales">
            <i class="bi bi-journal-text me-1"></i> Notes & Reminders
        </label>
    </div>
    <?php render_permission_controls_sales('notesreminder-sales', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][halloffame-sales]"
            id="<?php echo $section_prefix; ?>perm-module-halloffame-sales"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('halloffame-sales')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-halloffame-sales">
            <i class="bi bi-trophy me-1"></i> Hall of Fame
        </label>
    </div>
    <?php render_permission_controls_sales('halloffame-sales', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][announcement-sales]"
            id="<?php echo $section_prefix; ?>perm-module-announcement-sales"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('announcement-sales')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-announcement-sales">
            <i class="bi bi-megaphone me-1"></i> Announcements
        </label>
    </div>
    <?php render_permission_controls_sales('announcement-sales', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][messages-sales]"
            id="<?php echo $section_prefix; ?>perm-module-messages-sales"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('messages-sales')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-messages-sales">
            <i class="bi bi-chat-dots me-1"></i> Messages
        </label>
    </div>
    <?php render_permission_controls_sales('messages-sales', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][schedule-sales]"
            id="<?php echo $section_prefix; ?>perm-module-schedule-sales"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('schedule-sales')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-schedule-sales">
            <i class="bi bi-calendar-event me-1"></i> Schedule
        </label>
    </div>
    <?php render_permission_controls_sales('schedule-sales', $section_prefix); ?>
</div>