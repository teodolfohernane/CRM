<?php
$section_prefix = isset($section_prefix) ? $section_prefix : '';
if (!function_exists('render_permission_controls_dispatch')) {
    function render_permission_controls_dispatch($module_id, $section_prefix = '')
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
        <input class="form-check-input" type="checkbox" id="<?php echo $section_prefix; ?>select-all-dispatch"
            onclick="<?php echo rtrim($section_prefix, '-'); ?>ToggleSelectAllModules('DispatchModules', '<?php echo $section_prefix; ?>select-all-dispatch')">
        <label class="form-check-label fw-bold" for="<?php echo $section_prefix; ?>select-all-dispatch">
            Select All
        </label>
    </div>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Main</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dashboard-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-dashboard-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dashboard-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dashboard-dispatch">
            <i class="fas fa-chart-line me-1"></i> Dashboard
        </label>
    </div>
    <?php render_permission_controls_dispatch('dashboard-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][notes-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-notes-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('notes-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-notes-dispatch">
            <i class="fas fa-sticky-note me-1"></i> Notes and Reminders
        </label>
    </div>
    <?php render_permission_controls_dispatch('notes-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][management-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-management-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('management-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-management-dispatch">
            <i class="fas fa-tasks me-1"></i> Dispatch Management
        </label>
    </div>
    <?php render_permission_controls_dispatch('management-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][rateconfirmation-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-rateconfirmation-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('rateconfirmation-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-rateconfirmation-dispatch">
            <i class="fas fa-file-invoice-dollar me-1"></i> Rate Confirmation
        </label>
    </div>
    <?php render_permission_controls_dispatch('rateconfirmation-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][driverequipment-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-driverequipment-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('driverequipment-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-driverequipment-dispatch">
            <i class="fas fa-users me-1"></i> Driver | Equipment
        </label>
    </div>
    <?php render_permission_controls_dispatch('driverequipment-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][accountprofile-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-accountprofile-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('accountprofile-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-accountprofile-dispatch">
            <i class="fas fa-user-cog me-1"></i> Account Profile Setting
        </label>
    </div>
    <?php render_permission_controls_dispatch('accountprofile-dispatch', $section_prefix); ?>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Finance & Communication</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dispatcherpay-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-dispatcherpay-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dispatcherpay-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dispatcherpay-dispatch">
            <i class="fas fa-money-bill-wave me-1"></i> Dispatcher Pay
        </label>
    </div>
    <?php render_permission_controls_dispatch('dispatcherpay-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][announcement-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-announcement-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('announcement-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-announcement-dispatch">
            <i class="fas fa-bullhorn me-1"></i> Announcements
        </label>
    </div>
    <?php render_permission_controls_dispatch('announcement-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][schedule-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-schedule-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('schedule-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-schedule-dispatch">
            <i class="fas fa-calendar-alt me-1"></i> My Schedule
        </label>
    </div>
    <?php render_permission_controls_dispatch('schedule-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][brokerage-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-brokerage-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('brokerage-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-brokerage-dispatch">
            <i class="fas fa-handshake me-1"></i> Brokerage
        </label>
    </div>
    <?php render_permission_controls_dispatch('brokerage-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][halloffame-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-halloffame-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('halloffame-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-halloffame-dispatch">
            <i class="fas fa-trophy me-1"></i> Hall of Fame
        </label>
    </div>
    <?php render_permission_controls_dispatch('halloffame-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][messages-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-messages-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('messages-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-messages-dispatch">
            <i class="fas fa-envelope me-1"></i> Messages
        </label>
    </div>
    <?php render_permission_controls_dispatch('messages-dispatch', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][projectmanagement-dispatch]"
            id="<?php echo $section_prefix; ?>perm-module-projectmanagement-dispatch"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('projectmanagement-dispatch')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-projectmanagement-dispatch">
            <i class="fas fa-project-diagram me-1"></i> Project Management
        </label>
    </div>
    <?php render_permission_controls_dispatch('projectmanagement-dispatch', $section_prefix); ?>
</div>