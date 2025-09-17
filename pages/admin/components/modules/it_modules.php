<?php
$section_prefix = isset($section_prefix) ? $section_prefix : '';
if (!function_exists('render_permission_controls_it_module')) {
    function render_permission_controls_it_module($module_id, $section_prefix = '')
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
        <input class="form-check-input" type="checkbox" id="<?php echo $section_prefix; ?>select-all-it"
            onclick="<?php echo rtrim($section_prefix, '-'); ?>ToggleSelectAllModules('ItModules', '<?php echo $section_prefix; ?>select-all-it')">
        <label class="form-check-label fw-bold" for="<?php echo $section_prefix; ?>select-all-it">
            Select All
        </label>
    </div>
</div>

<div class="col-md-6">
    <!-- Main Navigation -->
    <div class="fw-bold mt-3 mb-2">Main Navigation</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dashboard-it]"
            id="<?php echo $section_prefix; ?>perm-module-dashboard-it"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dashboard-it')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dashboard-it">
            <i class="fas fa-home me-1"></i> Dashboard
        </label>
    </div>
    <?php render_permission_controls_it_module('dashboard-it', $section_prefix); ?>

    <!-- IT Management -->
    <div class="fw-bold mt-3 mb-2">IT Management</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][messages-it]"
            id="<?php echo $section_prefix; ?>perm-module-messages-it"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('messages-it')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-messages-it">
            <i class="fas fa-comments me-1"></i> Messages
        </label>
    </div>
    <?php render_permission_controls_it_module('messages-it', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][schedule-it]"
            id="<?php echo $section_prefix; ?>perm-module-schedule-it"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('schedule-it')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-schedule-it">
            <i class="fas fa-calendar me-1"></i> Schedule
        </label>
    </div>
    <?php render_permission_controls_it_module('schedule-it', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][announcement-it]"
            id="<?php echo $section_prefix; ?>perm-module-announcement-it"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('announcement-it')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-announcement-it">
            <i class="fas fa-bullhorn me-1"></i> Announcements
        </label>
    </div>
    <?php render_permission_controls_it_module('announcement-it', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][notes-it]"
            id="<?php echo $section_prefix; ?>perm-module-notes-it"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('notes-it')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-notes-it">
            <i class="fas fa-sticky-note me-1"></i> Notes & Reminders
        </label>
    </div>
    <?php render_permission_controls_it_module('notes-it', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][feedback-it]"
            id="<?php echo $section_prefix; ?>perm-module-feedback-it"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('feedback-it')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-feedback-it">
            <i class="fas fa-comment-dots me-1"></i> Feedback
        </label>
    </div>
    <?php render_permission_controls_it_module('feedback-it', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][hall-of-fame-it]"
            id="<?php echo $section_prefix; ?>perm-module-hall-of-fame-it"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('hall-of-fame-it')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-hall-of-fame-it">
            <i class="fas fa-trophy me-1"></i> Hall of Fame
        </label>
    </div>
    <?php render_permission_controls_it_module('hall-of-fame-it', $section_prefix); ?>
</div>

<div class="col-md-6">
    <!-- Account Management -->
    <div class="fw-bold mt-3 mb-2">Account Management</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][account-settings-it]"
            id="<?php echo $section_prefix; ?>perm-module-account-settings-it"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('account-settings-it')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-account-settings-it">
            <i class="fas fa-user-cog me-1"></i> Account Settings
        </label>
    </div>
    <?php render_permission_controls_it_module('account-settings-it', $section_prefix); ?>
</div>













