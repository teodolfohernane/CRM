<?php
$section_prefix = isset($section_prefix) ? $section_prefix : '';
if (!function_exists('render_permission_controls_driver')) {
    function render_permission_controls_driver($module_id, $section_prefix = '')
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
        <input class="form-check-input" type="checkbox" id="<?php echo $section_prefix; ?>select-all-driver"
            onclick="<?php echo rtrim($section_prefix, '-'); ?>ToggleSelectAllModules('DriverModules', '<?php echo $section_prefix; ?>select-all-driver')">
        <label class="form-check-label fw-bold" for="<?php echo $section_prefix; ?>select-all-driver">
            Select All
        </label>
    </div>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Main</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dashboard-driver]"
            id="<?php echo $section_prefix; ?>perm-module-dashboard-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dashboard-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dashboard-driver">
            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
        </label>
    </div>
    <?php render_permission_controls_driver('dashboard-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][tolls-driver]"
            id="<?php echo $section_prefix; ?>perm-module-tolls-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('tolls-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-tolls-driver">
            <i class="fas fa-road me-1"></i> Tolls
        </label>
    </div>
    <?php render_permission_controls_driver('tolls-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][fuel-driver]"
            id="<?php echo $section_prefix; ?>perm-module-fuel-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('fuel-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-fuel-driver">
            <i class="fas fa-gas-pump me-1"></i> Fuel Management
        </label>
    </div>
    <?php render_permission_controls_driver('fuel-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][payroll-driver]"
            id="<?php echo $section_prefix; ?>perm-module-payroll-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('payroll-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-payroll-driver">
            <i class="fas fa-money-bill-wave me-1"></i> Payroll Management
        </label>
    </div>
    <?php render_permission_controls_driver('payroll-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][loads-driver]"
            id="<?php echo $section_prefix; ?>perm-module-loads-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('loads-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-loads-driver">
            <i class="fas fa-file-invoice-dollar me-1"></i> Loads
        </label>
    </div>
    <?php render_permission_controls_driver('loads-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][loanrequest-driver]"
            id="<?php echo $section_prefix; ?>perm-module-loanrequest-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('loanrequest-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-loanrequest-driver">
            <i class="fas fa-hand-holding-usd me-1"></i> Loans Request
        </label>
    </div>
    <?php render_permission_controls_driver('loanrequest-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][leasepurchase-driver]"
            id="<?php echo $section_prefix; ?>perm-module-leasepurchase-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('leasepurchase-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-leasepurchase-driver">
            <i class="fas fa-file-invoice-dollar me-1"></i> Lease Purchase
        </label>
    </div>
    <?php render_permission_controls_driver('leasepurchase-driver', $section_prefix); ?>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Profile & Communication</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][announcement-driver]"
            id="<?php echo $section_prefix; ?>perm-module-announcement-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('announcement-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-announcement-driver">
            <i class="fas fa-bullhorn me-1"></i> Announcement
        </label>
    </div>
    <?php render_permission_controls_driver('announcement-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][halloffame-driver]"
            id="<?php echo $section_prefix; ?>perm-module-halloffame-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('halloffame-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-halloffame-driver">
            <i class="fas fa-trophy me-1"></i> Hall of Fame
        </label>
    </div>
    <?php render_permission_controls_driver('halloffame-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][profile-driver]"
            id="<?php echo $section_prefix; ?>perm-module-profile-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('profile-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-profile-driver">
            <i class="fas fa-id-card me-1"></i> Driver Profile
        </label>
    </div>
    <?php render_permission_controls_driver('profile-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][maintenance-driver]"
            id="<?php echo $section_prefix; ?>perm-module-maintenance-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('maintenance-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-maintenance-driver">
            <i class="fas fa-gavel me-1"></i> Maintenance
        </label>
    </div>
    <?php render_permission_controls_driver('maintenance-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][violations-driver]"
            id="<?php echo $section_prefix; ?>perm-module-violations-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('violations-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-violations-driver">
            <i class="fas fa-tools me-1"></i> Violation
        </label>
    </div>
    <?php render_permission_controls_driver('violations-driver', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][messages-driver]"
            id="<?php echo $section_prefix; ?>perm-module-messages-driver"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('messages-driver')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-messages-driver">
            <i class="fas fa-envelope me-1"></i> Messages
        </label>
    </div>
    <?php render_permission_controls_driver('messages-driver', $section_prefix); ?>
</div>