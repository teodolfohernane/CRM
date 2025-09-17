<?php
$section_prefix = isset($section_prefix) ? $section_prefix : '';
if (!function_exists('render_permission_controls_accounting_module')) {
    function render_permission_controls_accounting_module($module_id, $section_prefix = '')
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
        <input class="form-check-input" type="checkbox" id="<?php echo $section_prefix; ?>select-all-accounting"
            onclick="<?php echo rtrim($section_prefix, '-'); ?>ToggleSelectAllModules('AccountingModules', '<?php echo $section_prefix; ?>select-all-accounting')">
        <label class="form-check-label fw-bold" for="<?php echo $section_prefix; ?>select-all-accounting">
            Select All
        </label>
    </div>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Main</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dashboard-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-dashboard-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dashboard-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dashboard-accounting">
            <i class="fas fa-chart-line me-1"></i> Dashboard
        </label>
    </div>
    <?php render_permission_controls_accounting_module('dashboard-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][loads-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-loads-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('loads-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-loads-accounting">
            <i class="fas fa-truck-loading me-1"></i> Loads
        </label>
    </div>
    <?php render_permission_controls_accounting_module('loads-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][payroll-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-payroll-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('payroll-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-payroll-accounting">
            <i class="fas fa-money-check-alt me-1"></i> Payroll
        </label>
    </div>
    <?php render_permission_controls_accounting_module('payroll-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][deptpayroll-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-deptpayroll-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('deptpayroll-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-deptpayroll-accounting">
            <i class="fas fa-users-cog me-1"></i> Dept Payroll
        </label>
    </div>
    <?php render_permission_controls_accounting_module('deptpayroll-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][loans-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-loans-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('loans-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-loans-accounting">
            <i class="fas fa-hand-holding-usd me-1"></i> Loans
        </label>
    </div>
    <?php render_permission_controls_accounting_module('loans-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][tolls-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-tolls-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('tolls-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-tolls-accounting">
            <i class="fas fa-road me-1"></i> Tolls and Violations
        </label>
    </div>
    <?php render_permission_controls_accounting_module('tolls-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][truckrentals-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-truckrentals-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('truckrentals-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-truckrentals-accounting">
            <i class="fas fa-truck me-1"></i> Truck Rentals
        </label>
    </div>
    <?php render_permission_controls_accounting_module('truckrentals-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][leasepurchase-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-leasepurchase-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('leasepurchase-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-leasepurchase-accounting">
            <i class="fas fa-file-contract me-1"></i> Lease and Purchase
        </label>
    </div>
    <?php render_permission_controls_accounting_module('leasepurchase-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][lampugnano-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-lampugnano-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('lampugnano-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-lampugnano-accounting">
            <i class="fas fa-map-marker-alt me-1"></i> Lampugnano Payment Tracker
        </label>
    </div>
    <?php render_permission_controls_accounting_module('lampugnano-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][fuel-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-fuel-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('fuel-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-fuel-accounting">
            <i class="fas fa-gas-pump me-1"></i> Fuel Management
        </label>
    </div>
    <?php render_permission_controls_accounting_module('fuel-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][ifta-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-ifta-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('ifta-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-ifta-accounting">
            <i class="fas fa-file-invoice-dollar me-1"></i> IFTA
        </label>
    </div>
    <?php render_permission_controls_accounting_module('ifta-accounting', $section_prefix); ?>
</div>

<div class="col-md-6">
    <div class="fw-bold mt-3 mb-2">Profiles & Communication</div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][drivers-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-drivers-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('drivers-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-drivers-accounting">
            <i class="fas fa-user-tie me-1"></i> Driver's Profile
        </label>
    </div>
    <?php render_permission_controls_accounting_module('drivers-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][notes-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-notes-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('notes-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-notes-accounting">
            <i class="fas fa-sticky-note me-1"></i> Notes and Reminders
        </label>
    </div>
    <?php render_permission_controls_accounting_module('notes-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][messages-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-messages-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('messages-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-messages-accounting">
            <i class="fas fa-envelope me-1"></i> Messages
        </label>
    </div>
    <?php render_permission_controls_accounting_module('messages-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][dispatch-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-dispatch-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('dispatch-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-dispatch-accounting">
            <i class="fas fa-tasks me-1"></i> Dispatch and Authority
        </label>
    </div>
    <?php render_permission_controls_accounting_module('dispatch-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][schedule-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-schedule-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('schedule-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-schedule-accounting">
            <i class="fas fa-calendar-alt me-1"></i> Schedule
        </label>
    </div>
    <?php render_permission_controls_accounting_module('schedule-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][expenses-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-expenses-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('expenses-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-expenses-accounting">
            <i class="fas fa-receipt me-1"></i> Expenses
        </label>
    </div>
    <?php render_permission_controls_accounting_module('expenses-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][announcement-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-announcement-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('announcement-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-announcement-accounting">
            <i class="fas fa-bullhorn me-1"></i> Announcement
        </label>
    </div>
    <?php render_permission_controls_accounting_module('announcement-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][halloffame-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-halloffame-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('halloffame-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-halloffame-accounting">
            <i class="fas fa-award me-1"></i> Hall of Fame
        </label>
    </div>
    <?php render_permission_controls_accounting_module('halloffame-accounting', $section_prefix); ?>

    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="permissions[modules][insurance-accounting]"
            id="<?php echo $section_prefix; ?>perm-module-insurance-accounting"
            onchange="<?php echo rtrim($section_prefix, '-'); ?>ToggleModulePermissions('insurance-accounting')">
        <label class="form-check-label" for="<?php echo $section_prefix; ?>perm-module-insurance-accounting">
            <i class="fas fa-shield-alt me-1"></i> Insurance Profile
        </label>
    </div>
    <?php render_permission_controls_accounting_module('insurance-accounting', $section_prefix); ?>
</div>