<?php
$section_prefix = isset($section_prefix) ? $section_prefix : '';
if (!function_exists('render_permission_controls_admin_module')) {
    function render_permission_controls_admin_module($module_id, $section_prefix = '')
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
        <input class="form-check-input" type="checkbox" id="<?php echo $section_prefix; ?>select-all-admin"
            onclick="<?php echo rtrim($section_prefix, '-'); ?>ToggleSelectAllModules('AdminModules', '<?php echo $section_prefix; ?>select-all-admin')">
        <label class="form-check-label fw-bold" for="<?php echo $section_prefix; ?>select-all-admin">
            Select All
        </label>
    </div>
</div>
<div class="col-md-6">
    <!-- Main Navigation -->
    <div class="fw-bold mt-3 mb-2">Main Navigation</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dashboard-admin]"
            id="<?php echo $section_prefix; ?>perm-module-dashboard-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dashboard-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dashboard-admin">
            <i class="fas fa-home me-1"></i> Dashboard
        </label>
    </div>
    <?php render_permission_controls_admin_module('dashboard-admin', $section_prefix); ?>

    <!-- Management -->
    <div class="fw-bold mt-3 mb-2">Users Management</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][users-admin]"
            id="<?php echo $section_prefix; ?>perm-module-users-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('users-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-users-admin">
            <i class="fas fa-user me-1"></i> Users
        </label>
    </div>
    <?php render_permission_controls_admin_module('users-admin', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][activeusers-admin]"
            id="<?php echo $section_prefix; ?>perm-module-activeusers-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('activeusers-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-activeusers-admin">
            <i class="fas fa-user-clock me-1"></i> Active Users
        </label>
    </div>
    <?php render_permission_controls_admin_module('activeusers-admin', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][userlogs-admin]"
            id="<?php echo $section_prefix; ?>perm-module-userlogs-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('userlogs-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-userlogs-admin">
            <i class="fas fa-user-clock me-1"></i> User Logs
        </label>
    </div>
    <?php render_permission_controls_admin_module('userlogs-admin', $section_prefix); ?>

    <!-- Dept Management -->
    <div class="fw-bold mt-3 mb-2">Dept Management</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dispatch-admin]"
            id="<?php echo $section_prefix; ?>perm-module-dispatch-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dispatch-admin">
            <i class="fas fa-truck me-1"></i> Dispatch
        </label>
    </div>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][safety-admin]"
            id="<?php echo $section_prefix; ?>perm-module-safety-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-safety-admin">
            <i class="fas fa-tape me-1"></i> Safety
        </label>
    </div>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][accounting-admin]"
            id="<?php echo $section_prefix; ?>perm-module-accounting-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-accounting-admin">
            <i class="fas fa-calculator me-1"></i> Accounting
        </label>
    </div>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][compliance-admin]"
            id="<?php echo $section_prefix; ?>perm-module-compliance-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-compliance-admin">
            <i class="fas fa-balance-scale me-1"></i> Compliance
        </label>
    </div>


    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][sales-admin]"
            id="<?php echo $section_prefix; ?>perm-module-sales-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-sales-admin">
            <i class="fas fa-chart-line me-1"></i> Sales & Marketing
        </label>
    </div>


    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][brokerage-admin]"
            id="<?php echo $section_prefix; ?>perm-module-brokerage-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-brokerage-admin">
            <i class="fas fa-briefcase me-1"></i> Brokerage
        </label>
    </div>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][driveroverview-admin]"
            id="<?php echo $section_prefix; ?>perm-module-driveroverview-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-driveroverview-admin">
            <i class="fas fa-chart-bar me-1"></i> Driver Overview
        </label>
    </div>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][driverprofiles-admin]"
            id="<?php echo $section_prefix; ?>perm-module-driverprofiles-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-driverprofiles-admin">
            <i class="fas fa-user-plus me-1"></i> Driver Profiles
        </label>
    </div>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][driverlogs-admin]"
            id="<?php echo $section_prefix; ?>perm-module-driverlogs-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-driverlogs-admin">
            <i class="fas fa-clipboard-list me-1"></i> Driver Logs
        </label>
    </div>

    <!-- Communication -->
    <div class="fw-bold mt-3 mb-2">Communication</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][announcement-admin]"
            id="<?php echo $section_prefix; ?>perm-module-announcement-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('announcement-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-announcement-admin">
            <i class="fas fa-bullhorn me-1"></i> Post an Announcement
        </label>
    </div>
    <?php render_permission_controls_admin_module('announcement-admin', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][messages-admin]"
            id="<?php echo $section_prefix; ?>perm-module-messages-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-messages-admin">
            <i class="fas fa-envelope me-1"></i> Messages
        </label>
    </div>
</div>

<div class="col-md-6">
    <!-- Recognition -->
    <div class="fw-bold mt-3 mb-2">Recognition</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][halloffame-admin]"
            id="<?php echo $section_prefix; ?>perm-module-halloffame-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('halloffame-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-halloffame-admin">
            <i class="fas fa-trophy me-1"></i> Hall of Fame
        </label>
    </div>
    <?php render_permission_controls_admin_module('halloffame-admin', $section_prefix); ?>

    <!-- File Manager -->
    <div class="fw-bold mt-3 mb-2">File Manager</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][filemanager-admin]"
            id="<?php echo $section_prefix; ?>perm-module-filemanager-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('filemanager-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-filemanager-admin">
            <i class="fas fa-folder me-1"></i> File Manager
        </label>
    </div>
    <?php render_permission_controls_admin_module('filemanager-admin', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][folder-admin]"
            id="<?php echo $section_prefix; ?>perm-module-folder-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('folder-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-folder-admin">
            <i class="fas fa-folder-open me-1"></i> Folder
        </label>
    </div>
    <?php render_permission_controls_admin_module('folder-admin', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][retrieval-admin]"
            id="<?php echo $section_prefix; ?>perm-module-retrieval-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('retrieval-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-retrieval-admin">
            <i class="fas fa-download me-1"></i> Retrieval
        </label>
    </div>
    <?php render_permission_controls_admin_module('retrieval-admin', $section_prefix); ?>

    <!-- Schedule -->
    <div class="fw-bold mt-3 mb-2">Schedule</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][schedule-admin]"
            id="<?php echo $section_prefix; ?>perm-module-schedule-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('schedule-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-schedule-admin">
            <i class="fas fa-calendar-alt me-1"></i> Schedule
        </label>
    </div>
    <?php render_permission_controls_admin_module('schedule-admin', $section_prefix); ?>

    <!-- Reports -->
    <div class="fw-bold mt-3 mb-2">Reports</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][reports-admin]"
            id="<?php echo $section_prefix; ?>perm-module-reports-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('reports-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-reports-admin">
            <i class="fas fa-chart-pie me-1"></i> Reports
        </label>
    </div>
    <?php render_permission_controls_admin_module('reports-admin', $section_prefix); ?>

    <!-- Settings -->
    <div class="fw-bold mt-3 mb-2">Settings</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][accountsettings-admin]"
            id="<?php echo $section_prefix; ?>perm-module-accountsettings-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-accountsettings-admin">
            <i class="fas fa-user-cog me-1"></i> Account Setting
        </label>
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][systemsettings-admin]"
            id="<?php echo $section_prefix; ?>perm-module-systemsettings-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-systemsettings-admin">
            <i class="fas fa-cog me-1"></i> System Settings
        </label>
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][systemlogs-admin]"
            id="<?php echo $section_prefix; ?>perm-module-systemlogs-admin">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-systemlogs-admin">
            <i class="fas fa-server me-1"></i> System Logs
        </label>
    </div>

    <!-- Other -->
    <div class="fw-bold mt-3 mb-2">Other</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][quicklinks-admin]"
            id="<?php echo $section_prefix; ?>perm-module-quicklinks-admin"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('quicklinks-admin')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-quicklinks-admin">
            <i class="fas fa-link me-1"></i> QuickLinks
        </label>
    </div>
    <?php render_permission_controls_admin_module('quicklinks-admin', $section_prefix); ?>

</div>