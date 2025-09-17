<?php


require_once __DIR__ . '/../helper/user_module_access.php';

$current_page = basename($_SERVER['PHP_SELF']);

// --- SYSTEM SETTINGS ---
$stmt = $conn->prepare("SELECT setting_value FROM tblsystem_settings WHERE setting_key = 'logo_url' LIMIT 1");
$stmt->execute();
$logo = $stmt->fetchColumn();
$stmt = $conn->prepare("SELECT setting_value FROM tblsystem_settings WHERE setting_key = 'company_name' LIMIT 1");
$stmt->execute();
$company_name = $stmt->fetchColumn();
if (!$company_name) {
  $company_name = 'Asset Transport';
}
$profile_bg = $logo ? ('/projectasset/' . $logo) : '/projectasset/media/asset-corp.png';

$unread_message_count = 20;

// Dept Management active pages
$dept_management_active_pages = [
  // Accounting
  'accounting.view.php',
  'accounting_overview.view.php',
  // Dispatch
  'dispatch.view.php',
  'dispatch_overview.view.php',
  // Safety
  'safety.view.php',
  'safety_admin_overview.view.php',
  // Compliance
  'compliance.view.php',
  // Driver
  'add_driver_profile.view.php',
  'driver_logs.view.php',
  'driver_overview.view.php',
  'driver_profile.view.php',
  // Brokerage
  'brokerage.view.php',
  // Sales/Marketing (if needed)
  'sales.view.php',
];

$is_dept_management_active = in_array($current_page, $dept_management_active_pages);

?>
<aside class="sidenav custom-sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl fixed-start"
  id="sidenav-main">

  <!-- Close button for mobile sidebar -->
  <button class="btn-close d-block d-md-none sidebar-close-btn" type="button" aria-label="Close"
    style="position:absolute;top:10px;right:10px;z-index:1100;display:none;"></button>

  <div class="company-banner"
    style="margin-bottom:5rem; position:relative; background: url('<?php echo $profile_bg; ?>') center center/cover no-repeat; min-height: 200px;">
    <div style="position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(30,40,50,0.05);z-index:1;">
    </div>
    <div id="profile-photo-wrapper"
      style="position: absolute; bottom: -70px; left: 50%; transform: translateX(-50%); z-index: 2;"></div>
  </div>

  <div class="collapse navbar-collapse w-auto" id="sidenav-collapse-main">
    <div id="profile-info-wrapper" class="text-center" style="width:100%;">
      <div id="profile-name" class="fw-bold">&nbsp;</div>
      <div id="profile-email">&nbsp;</div>
    </div>

    <ul class="navbar-nav custom-navbar">
      <!-- ADMIN SECTION -->
      <li class="nav-item mt-2">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Main Navigation</h6>
      </li>
      <!-- Dashboard -->
      <?php if (has_access('dashboard-admin')): ?>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'dashboard.view.php') ? 'active' : ''; ?>"
            href="/projectasset/pages/admin/dashboard.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-home text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- Users Management Dropdown -->
      <?php if (has_access('users-admin') || has_access('activeusers-admin') || has_access('userlogs-admin')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Management</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo (
            $current_page == 'users.view.php' ||
            $current_page == 'active_users.view.php' ||
            $current_page == 'user_logs.view.php'
          ) ? 'active' : ''; ?>" href="#usersMenu" data-bs-toggle="collapse" role="button" aria-expanded="<?php echo (
                 $current_page == 'users.view.php' ||
                 $current_page == 'active_users.view.php' ||
                 $current_page == 'user_logs.view.php'
               ) ? 'true' : 'false'; ?>" aria-controls="usersMenu">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-users-cog text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Users</span>
          </a>
          <div class="collapse <?php echo (
            $current_page == 'users.view.php' ||
            $current_page == 'active_users.view.php' ||
            $current_page == 'user_logs.view.php'
          ) ? 'show' : ''; ?>" id="usersMenu">
            <ul class="nav flex-column ps-5 no-bullets">
              <?php if (has_access('users-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'users.view.php') ? 'active' : ''; ?>"
                    href="/projectasset/pages/admin/users.view.php">
                    <i class="fas fa-user me-2"></i>Users
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('activeusers-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'active_users.view.php') ? 'active' : ''; ?>"
                    href="/projectasset/pages/admin/active_users.view.php">
                    <i class="fas fa-user-clock me-2"></i>Active Users
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('userlogs-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'user_logs.view.php') ? 'active' : ''; ?>"
                    href="/projectasset/pages/admin/user_logs.view.php">
                    <i class="fas fa-user-clock me-2"></i>User Logs
                  </a>
                </li>
              <?php endif; ?>
            </ul>
          </div>
        </li>
      <?php endif; ?>

      <!-- Dept Management -->
      <?php if (
        has_access('dispatch-admin') || has_access('safety-admin') || has_access('accounting-admin') ||
        has_access('driveroverview-admin') || has_access('driverprofiles-admin') || has_access('driverlogs-admin')
      ): ?>
        <li class="nav-item">
          <a class="nav-link <?php echo $is_dept_management_active ? 'active' : ''; ?>" href="#systemManagementMenu"
            data-bs-toggle="collapse" role="button"
            aria-expanded="<?php echo $is_dept_management_active ? 'true' : 'false'; ?>"
            aria-controls="systemManagementMenu">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-cogs text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Department</span>
          </a>
          <div class="collapse <?php echo $is_dept_management_active ? 'show' : ''; ?>" id="systemManagementMenu">
            <ul class="nav flex-column ps-5 no-bullets">
              <?php if (has_access('dispatch-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo (
                    $current_page == 'dispatch.view.php' ||
                    $current_page == 'dispatch_overview.view.php'
                  ) ? 'active' : ''; ?>" href="/projectasset/pages/admin/department/dispatch/dispatch_overview.view.php">
                    <i class="fas fa-truck me-2"></i>Dispatch
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('safety-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo (
                    $current_page == 'safety.view.php' ||
                    $current_page == 'safety_admin_overview.view.php'
                  ) ? 'active' : ''; ?>" href="/projectasset/pages/admin/department/safety/safety_admin_overview.view.php">
                    <i class="fas fa-tape me-2"></i>
                    Safety
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('compliance-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'compliance.view.php') ? 'active' : ''; ?>"
                    href="/projectasset/pages/admin/department/compliance/compliance.view.php">
                    <i class="fas fa-balance-scale me-2"></i>Compliance
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('brokerage-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'brokerage.view.php') ? 'active' : ''; ?>"
                    href="/projectasset/pages/admin/department/brokerage/brokerage.view.php">
                    <i class="fas fa-briefcase me-2"></i>Brokerage
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('accounting-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo (
                    $current_page == 'accounting.view.php' ||
                    $current_page == 'accounting_overview.view.php'
                  ) ? 'active' : ''; ?>" href="/projectasset/pages/admin/department/accounting/accounting_overview.view.php">
                    <i class="fas fa-calculator me-2"></i>Accounting
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('sales-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo (
                    $current_page == 'sales.view.php'
                  ) ? 'active' : ''; ?>" href="/projectasset/pages/admin/department/sales/sales.view.php">
                    <i class="fas fa-chart-line me-2"></i>Sales & Marketing
                  </a>
                </li>
              <?php endif; ?>
              <!-- Drivers Collapsible Start -->
              <?php if (has_access('driveroverview-admin') || has_access('driverprofiles-admin') || has_access('driverlogs-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo (
                    $current_page == 'add_driver_profile.view.php' ||
                    $current_page == 'driver_logs.view.php' ||
                    $current_page == 'driver_overview.view.php' ||
                    $current_page == 'driver_profile.view.php'
                  ) ? 'active' : ''; ?>" href="#driversMenu" data-bs-toggle="collapse" role="button" aria-expanded="<?php echo (
                         $current_page == 'add_driver_profile.view.php' ||
                         $current_page == 'driver_logs.view.php' ||
                         $current_page == 'driver_overview.view.php' ||
                         $current_page == 'driver_profile.view.php'
                       ) ? 'true' : 'false'; ?>" aria-controls="driversMenu">
                    <i class="fas fa-id-badge me-2"></i>Drivers
                  </a>
                  <div class="collapse <?php echo (
                    $current_page == 'add_driver_profile.view.php' ||
                    $current_page == 'driver_logs.view.php' ||
                    $current_page == 'driver_overview.view.php' ||
                    $current_page == 'driver_profile.view.php'
                  ) ? 'show' : ''; ?>" id="driversMenu">
                    <ul class="nav flex-column ps-4">
                      <?php if (has_access('driveroverview-admin')): ?>
                        <li class="nav-item">
                          <a class="nav-link <?php echo ($current_page == 'driver_overview.view.php') ? 'active' : ''; ?>"
                            href="/projectasset/pages/admin/department/driver/driver_overview.view.php">
                            <i class="fas fa-chart-bar me-2"></i>Overview
                          </a>
                        </li>
                      <?php endif; ?>
                      <?php if (has_access('driverprofiles-admin')): ?>
                        <li class="nav-item">
                          <a class="nav-link <?php echo ($current_page == 'driver_profile.view.php') ? 'active' : ''; ?>"
                            href="/projectasset/pages/admin/department/driver/driver_profile.view.php">
                            <i class="fas fa-user-plus me-2"></i>Driver Profiles
                          </a>
                        </li>
                      <?php endif; ?>
                      <?php if (has_access('driverlogs-admin')): ?>
                        <li class="nav-item">
                          <a class="nav-link <?php echo ($current_page == 'driver_logs.view.php') ? 'active' : ''; ?>"
                            href="/projectasset/pages/admin/department/driver/driver_logs.view.php">
                            <i class="fas fa-clipboard-list me-2"></i>Driver Logs
                          </a>
                        </li>
                      <?php endif; ?>
                    </ul>
                  </div>
                </li>
              <?php endif; ?>
              <!-- Drivers Collapsible End -->
            </ul>
          </div>
        </li>
      <?php endif; ?>

      <!-- COMMUNICATION -->
      <?php if (has_access('announcement-admin')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Communication</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'announcement.view.php') ? 'active' : ''; ?>"
            href="/projectasset/pages/admin/announcement.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-bullhorn text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Post an Announcement</span>
          </a>
        </li>
      <?php endif; ?>
      <?php if (has_access('messages-admin')): ?>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'messaging.view.php') ? 'active' : ''; ?>"
            href="/projectasset/pages/admin/messaging.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-envelope text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Messaging</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- RECOGNITION -->
      <?php if (has_access('halloffame-admin')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Recognition</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'hall_of_fame.view.php') ? 'active' : ''; ?>"
            href="/projectasset/pages/admin/hall_of_fame.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-trophy text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Hall of Fame</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- FILE MANAGER -->
      <?php if (has_access('filemanager-admin') || has_access('folder-admin') || has_access('retrieval-admin')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">File Manager</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo (
            $current_page == 'file_manager.view.php' ||
            $current_page == 'retrieval.view.php'
          ) ? 'active' : ''; ?>" href="#fileManagerMenu" data-bs-toggle="collapse" role="button" aria-expanded="<?php echo (
                 $current_page == 'file_manager.view.php' ||
                 $current_page == 'retrieval.view.php'
               ) ? 'true' : 'false'; ?>" aria-controls="fileManagerMenu">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-folder text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">File Manager</span>
          </a>
          <div class="collapse <?php echo (
            $current_page == 'file_manager.view.php' ||
            $current_page == 'retrieval.view.php'
          ) ? 'show' : ''; ?>" id="fileManagerMenu">
            <ul class="nav flex-column ps-5 no-bullets">
              <?php if (has_access('folder-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'file_manager.view.php') ? 'active' : ''; ?>"
                    href="/projectasset/pages/admin/file_manager.view.php">
                    <i class="fas fa-folder-open me-2"></i>Files
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('retrieval-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'retrieval.view.php') ? 'active' : ''; ?>"
                    href="/projectasset/pages/admin/retrieval.view.php">
                    <i class="fas fa-download me-2"></i>Retrieval
                  </a>
                </li>
              <?php endif; ?>
            </ul>
          </div>
        </li>
      <?php endif; ?>

      <!-- SCHEDULE -->
      <?php if (has_access('schedule-admin')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Schedule</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'scheduling.view.php') ? 'active' : ''; ?>"
            href="/projectasset/pages/admin/scheduling.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-calendar-alt text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Schedule</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- TASK MANAGEMENT -->
      <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Task Management</h6>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo (
          $current_page == 'to.do.list.php' ||
          $current_page == 'complete_task.php'
        ) ? 'active' : ''; ?>" href="#taskManagementMenu" data-bs-toggle="collapse" role="button" aria-expanded="<?php echo (
             $current_page == 'to.do.list.php' ||
             $current_page == 'complete_task.php'
           ) ? 'true' : 'false'; ?>" aria-controls="taskManagementMenu">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-tasks text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">Tasks</span>
        </a>
        <div class="collapse <?php echo (
          $current_page == 'to.do.list.php' ||
          $current_page == 'complete_task.php'
        ) ? 'show' : ''; ?>" id="taskManagementMenu">
          <ul class="nav flex-column ps-5 no-bullets">
            <li class="nav-item">
              <a class="nav-link <?php echo ($current_page == 'to.do.list.php') ? 'active' : ''; ?>"
                href="/projectasset/pages/admin/to.do.list.php">
                <i class="fas fa-list-ul me-2"></i>To Do List
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?php echo ($current_page == 'complete_task.php') ? 'active' : ''; ?>"
                href="/projectasset/pages/admin/complete_task.php">
                <i class="fas fa-check-circle me-2"></i>Complete Task
              </a>
            </li>
          </ul>
        </div>
      </li>

      <!-- REPORTS -->
      <?php if (has_access('reports-admin')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Reports</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'reports.view.php') ? 'active' : ''; ?>"
            href="/projectasset/pages/admin/reports.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-chart-pie text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Reports</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- SETTINGS -->
      <?php if (has_access('accountsettings-admin') || has_access('systemsettings-admin') || has_access('systemlogs-admin')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Settings</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo (
            $current_page == 'account_settings.view.php' ||
            $current_page == 'system_settings.view.php' ||
            $current_page == 'system_logs.view.php'
          ) ? 'active' : ''; ?>" href="#settingsMenu" data-bs-toggle="collapse" role="button" aria-expanded="<?php echo (
                 $current_page == 'account_settings.view.php' ||
                 $current_page == 'system_settings.view.php' ||
                 $current_page == 'system_logs.view.php'
               ) ? 'true' : 'false'; ?>" aria-controls="settingsMenu">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-cog text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Settings</span>
          </a>
          <div class="collapse <?php echo (
            $current_page == 'account_settings.view.php' ||
            $current_page == 'system_settings.view.php' ||
            $current_page == 'system_logs.view.php'
          ) ? 'show' : ''; ?>" id="settingsMenu">
            <ul class="nav flex-column ps-5 no-bullets">
              <?php if (has_access('systemsettings-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'system_settings.view.php') ? 'active' : ''; ?>"
                    href="/projectasset/pages/admin/system_settings.view.php">
                    <i class="fas fa-cog me-2"></i>System Settings
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('systemlogs-admin')): ?>
                <li class="nav-item">
                  <a class="nav-link disabled" tabindex="-1" aria-disabled="true" style="pointer-events:none;opacity:0.5;">
                    <i class="fas fa-server me-2"></i>System Logs
                    <span class="ms-2 text-warning" style="font-size:0.9em;">Coming Soon</span>
                  </a>
                </li>
              <?php endif; ?>
            </ul>
          </div>
        </li>
      <?php endif; ?>

      <!-- OTHER -->
      <?php if (has_access('quicklinks-admin')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Other</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'quicklinks.view.php') ? 'active' : ''; ?>"
            href="/projectasset/pages/admin/quicklinks.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center position-relative">
              <i class="fas fa-link text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">
              QuickLinks
              <span style="font-size:1.1em; vertical-align:middle; margin-left:0.3em;"></span>
            </span>
          </a>
        </li>
      <?php endif; ?>

      <!-- LOGOUT always visible -->
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == '../../logout.php') ? 'active' : ''; ?>"
          href="/projectasset/logout.php">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-sign-out-alt text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">Logout</span>
        </a>
      </li>
    </ul>
  </div>
</aside>


<?php include __DIR__ . '/safety_view_modal.php'; ?>
<?php include __DIR__ . '/dispatch_view_modal.php'; ?>
<?php include __DIR__ . '/accounting_view_modal.php'; ?>