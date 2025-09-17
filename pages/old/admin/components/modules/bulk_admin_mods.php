<div id="bulkAdminModules" style="display: none;">
    <div class="row">
        <div class="col-12 mb-2">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="bulk-select-all-admin"
                    onclick="toggleBulkSelectAllModule('admin')">
                <label class="form-check-label fw-bold" for="bulk-select-all-admin">
                    Select All
                </label>
            </div>
        </div>
        <div class="col-6">
            <!-- Main Navigation -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.dashboard]"
                    id="bulk-perm-module-dashboard-admin">
                <label class="form-check-label" for="bulk-perm-module-dashboard-admin">
                    <i class="fas fa-home me-1"></i> Dashboard
                </label>
            </div>
            <!-- Users Management -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.users]"
                    id="bulk-perm-module-users-admin">
                <label class="form-check-label" for="bulk-perm-module-users-admin">
                    <i class="fas fa-user me-1"></i> Users
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.active_users]"
                    id="bulk-perm-module-activeusers-admin">
                <label class="form-check-label" for="bulk-perm-module-activeusers-admin">
                    <i class="fas fa-user-clock me-1"></i> Active Users
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.user_logs]"
                    id="bulk-perm-module-userlogs-admin">
                <label class="form-check-label" for="bulk-perm-module-userlogs-admin">
                    <i class="fas fa-user-clock me-1"></i> User Logs
                </label>
            </div>
            <!-- Dept Management -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.dispatch]"
                    id="bulk-perm-module-dispatch-admin">
                <label class="form-check-label" for="bulk-perm-module-dispatch-admin">
                    <i class="fas fa-truck me-1"></i> Dispatch
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.safety]"
                    id="bulk-perm-module-safety-admin">
                <label class="form-check-label" for="bulk-perm-module-safety-admin">
                    <i class="fas fa-tape me-1"></i> Safety
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.accounting]"
                    id="bulk-perm-module-accounting-admin">
                <label class="form-check-label" for="bulk-perm-module-accounting-admin">
                    <i class="fas fa-calculator me-1"></i> Accounting
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.compliance]"
                    id="bulk-perm-module-compliance-admin">
                <label class="form-check-label" for="bulk-perm-module-compliance-admin">
                    <i class="fas fa-balance-scale me-1"></i> Compliance
                </label>
            </div>
            <!-- Brokerage -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.brokerage]"
                    id="bulk-perm-module-brokerage-admin">
                <label class="form-check-label" for="bulk-perm-module-brokerage-admin">
                    <i class="fas fa-briefcase me-1"></i> Brokerage
                </label>
            </div>
            <!-- Drivers -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.driver_overview]"
                    id="bulk-perm-module-driveroverview-admin">
                <label class="form-check-label" for="bulk-perm-module-driveroverview-admin">
                    <i class="fas fa-chart-bar me-1"></i> Driver
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.driver_profiles]"
                    id="bulk-perm-module-driverprofiles-admin">
                <label class="form-check-label" for="bulk-perm-module-driverprofiles-admin">
                    <i class="fas fa-user-plus me-1"></i> Driver Profiles
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.driver_logs]"
                    id="bulk-perm-module-driverlogs-admin">
                <label class="form-check-label" for="bulk-perm-module-driverlogs-admin">
                    <i class="fas fa-clipboard-list me-1"></i> Driver Logs
                </label>
            </div>
            <!-- Communication -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.announcement]"
                    id="bulk-perm-module-announcement-admin">
                <label class="form-check-label" for="bulk-perm-module-announcement-admin">
                    <i class="fas fa-bullhorn me-1"></i> Post an Announcement
                </label>
            </div>


            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.messages]"
                    id="bulk-perm-module-messages-admin">
                <label class="form-check-label" for="bulk-perm-module-messages-admin">
                    <i class="fas fa-envelope me-1"></i> Messages
                </label>
            </div>
            <!-- Hall of Fame -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.hall_of_fame]"
                    id="bulk-perm-module-halloffame-admin">
                <label class="form-check-label" for="bulk-perm-module-halloffame-admin">
                    <i class="fas fa-trophy me-1"></i> Hall of Fame
                </label>
            </div>
        </div>
        <div class="col-6">
            <!-- File Manager -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.file_manager]"
                    id="bulk-perm-module-filemanager-admin">
                <label class="form-check-label" for="bulk-perm-module-filemanager-admin">
                    <i class="fas fa-folder me-1"></i> File Manager
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.folder]"
                    id="bulk-perm-module-folder-admin">
                <label class="form-check-label" for="bulk-perm-module-folder-admin">
                    <i class="fas fa-folder-open me-1"></i> Folder
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.retrieval]"
                    id="bulk-perm-module-retrieval-admin">
                <label class="form-check-label" for="bulk-perm-module-retrieval-admin">
                    <i class="fas fa-download me-1"></i> Retrieval
                </label>
            </div>
            <!-- Schedule -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.schedule]"
                    id="bulk-perm-module-schedule-admin">
                <label class="form-check-label" for="bulk-perm-module-schedule-admin">
                    <i class="fas fa-calendar-alt me-1"></i> Schedule
                </label>
            </div>
            <!-- Reports -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.reports]"
                    id="bulk-perm-module-reports-admin">
                <label class="form-check-label" for="bulk-perm-module-reports-admin">
                    <i class="fas fa-chart-pie me-1"></i> Reports
                </label>
            </div>
            <!-- Settings -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.account_settings]"
                    id="bulk-perm-module-accountsettings-admin">
                <label class="form-check-label" for="bulk-perm-module-accountsettings-admin">
                    <i class="fas fa-user-cog me-1"></i> Account Setting
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.system_settings]"
                    id="bulk-perm-module-systemsettings-admin">
                <label class="form-check-label" for="bulk-perm-module-systemsettings-admin">
                    <i class="fas fa-cog me-1"></i> System Settings
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.system_logs]"
                    id="bulk-perm-module-systemlogs-admin">
                <label class="form-check-label" for="bulk-perm-module-systemlogs-admin">
                    <i class="fas fa-server me-1"></i> System Logs
                </label>
            </div>
            <!-- QuickLinks -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.quicklinks]"
                    id="bulk-perm-module-quicklinks-admin">
                <label class="form-check-label" for="bulk-perm-module-quicklinks-admin">
                    <i class="fas fa-link me-1"></i> QuickLinks
                </label>
            </div>
            <!-- Logout (optional, usually not restricted) -->
        </div>
    </div>
</div>