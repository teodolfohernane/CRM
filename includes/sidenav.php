<?php

require_once 'helper/user_access.php';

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
$profile_bg = $logo ? ('../../' . $logo) : '/media/asset-corp.png';

// --- USER ACCESS LOGIC ---
$user_id = $_SESSION['admin_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? null;
$user_source = $_SESSION['source'] ?? null;

$feature_map = [
  'dashboard' => 'dashboard.view.php',
  'users' => 'users.view.php',
  'active_users' => 'availability.view.php',
  'user_logs' => 'user_logs.view.php',
  'dispatch' => 'dispatch.view.php',
  'safety' => 'safety.view.php',
  'accounting' => 'accounting.view.php',
  'announcement' => 'announcement.view.php',
  'driver_overview' => 'driver_overview.view.php',
  'driver_profiles' => 'add_driver_profile.view.php',
  'driver_logs' => 'driver_logs.view.php',
  'file_manager' => 'file_manager.view.php',
  'files' => 'file_manager.view.php',
  'retrieval' => 'retrieval.view.php',
  'reports' => 'reports.view.php',
  'account_settings' => 'account_settings.view.php',
  'system_settings' => 'system_settings.view.php',
  'system_logs' => 'system_logs.view.php',
  'quicklinks' => 'quicklinks.view.php'
];

$allowed_features = [];
if ($user_source !== 'tbladmin' && $user_type === 'admin' && $user_id) {
  // Only for tbluser admin, not tbladmin
  $stmt = $conn->prepare("SELECT permission FROM user_permissions WHERE user_id = ? AND granted = 1");
  $stmt->execute([$user_id]);
  $allowed_features = $stmt->fetchAll(PDO::FETCH_COLUMN);
}




// --- Unread message count logic ---
$unread_message_count = 20;
// if (isset($_SESSION['user_id'])) {
//   $stmt = $conn->prepare("SELECT COUNT(*) FROM tblmessages WHERE recipient_id = ? AND is_read = 0");
//   $stmt->execute([$_SESSION['user_id']]);
//   $unread_message_count = $stmt->fetchColumn();
// }
?>
<aside class="sidenav custom-sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl fixed-start"
  id="sidenav-main">

  <!-- Close button for mobile sidebar -->
  <button class="btn-close d-block d-md-none sidebar-close-btn" type="button" aria-label="Close"
    style="position:absolute;top:10px;right:10px;z-index:1100;display:none;"></button>

  <div class="company-banner mb-6"
    style="position:relative; background: url('<?php echo $profile_bg; ?>') center center/cover no-repeat; min-height: 160px;">
    <div style="position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(30,40,50,0.55);z-index:1;">
    </div>
    <div id="profile-photo-wrapper"></div>
  </div>

  <div class="collapse navbar-collapse w-auto" id="sidenav-collapse-main">
    <div id="profile-info-wrapper" class="text-center" style="width:100%;">
      <div id="profile-name" class="fw-bold">&nbsp;</div>
      <div id="profile-email">&nbsp;</div>
    </div>

    <ul class="navbar-nav">
      <!-- ADMIN SECTION -->
      <li class="nav-item mt-2">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Main Navigation</h6>
      </li>
      <!-- Dashboard -->
      <?php if (has_access('dashboard')): ?>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'dashboard.view.php') ? 'active' : ''; ?>"
            href="dashboard.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-home text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- Users Management Dropdown -->
      <?php if (has_access('users') || has_access('active_users') || has_access('user_logs')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Management</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo (
            $current_page == 'users.view.php' ||
            $current_page == 'availability.view.php' ||
            $current_page == 'user_logs.view.php'
          ) ? 'active' : ''; ?>" href="#usersMenu" data-bs-toggle="collapse" role="button" aria-expanded="<?php echo (
                 $current_page == 'users.view.php' ||
                 $current_page == 'availability.view.php' ||
                 $current_page == 'user_logs.view.php'
               ) ? 'true' : 'false'; ?>" aria-controls="usersMenu">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-users-cog text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Users Management</span>
          </a>
          <div class="collapse <?php echo (
            $current_page == 'users.view.php' ||
            $current_page == 'availability.view.php' ||
            $current_page == 'user_logs.view.php'
          ) ? 'show' : ''; ?>" id="usersMenu">
            <ul class="nav flex-column ps-5 no-bullets">
              <?php if (has_access('users')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'users.view.php') ? 'active' : ''; ?>"
                    href="users.view.php">
                    <i class="fas fa-user me-2"></i>Users
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('active_users')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'availability.view.php') ? 'active' : ''; ?>"
                    href="availability.view.php">
                    <i class="fas fa-user-clock me-2"></i>Active Users
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('user_logs')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'user_logs.view.php') ? 'active' : ''; ?>"
                    href="user_logs.view.php">
                    <i class="fas fa-user-clock me-2"></i>User Logs
                  </a>
                </li>
              <?php endif; ?>
            </ul>
          </div>
        </li>
      <?php endif; ?>

      <!-- Dept Management -->
      <?php if (has_access('dispatch') || has_access('safety') || has_access('accounting') || has_access('driver_overview') || has_access('driver_profiles') || has_access('driver_logs')): ?>
        <li class="nav-item">
          <a class="nav-link <?php echo (
            $current_page == 'dispatch.view.php' ||
            $current_page == 'safety.view.php' ||
            $current_page == 'accounting.view.php' ||
            $current_page == 'add_driver_profile.view.php' ||
            $current_page == 'driver_logs.view.php' ||
            $current_page == 'sales.view.php' ||
            $current_page == 'marketing.view.php'
          ) ? 'active' : ''; ?>" href="#systemManagementMenu" data-bs-toggle="collapse" role="button" aria-expanded="<?php echo (
                 $current_page == 'dispatch.view.php' ||
                 $current_page == 'safety.view.php' ||
                 $current_page == 'accounting.view.php' ||
                 $current_page == 'add_driver_profile.view.php' ||
                 $current_page == 'driver_logs.view.php' ||
                 $current_page == 'sales.view.php' ||
                 $current_page == 'marketing.view.php'
               ) ? 'true' : 'false'; ?>" aria-controls="systemManagementMenu">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-cogs text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Dept Management</span>
          </a>
          <div class="collapse <?php echo (
            $current_page == 'dispatch.view.php' ||
            $current_page == 'safety.view.php' ||
            $current_page == 'accounting.view.php' ||
            $current_page == 'add_driver_profile.view.php' ||
            $current_page == 'driver_logs.view.php' ||
            $current_page == 'sales.view.php' ||
            $current_page == 'marketing.view.php'
          ) ? 'show' : ''; ?>" id="systemManagementMenu">
            <ul class="nav flex-column ps-5 no-bullets">
              <?php if (has_access('dispatch')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'dispatch.view.php') ? 'active' : ''; ?>" href="#"
                    onclick="showDispatchModal(event)">
                    <i class="fas fa-truck me-2"></i>Dispatch
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('safety')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'safety.view.php') ? 'active' : ''; ?>" href="#"
                    onclick="showSafetyModal(event)">
                    <i class="fas fa-tape me-2"></i>
                    Safety
                  </a>
                </li>
              <?php endif; ?>
              <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'compliance.view.php') ? 'active' : ''; ?>"
                  href="compliance.view.php">
                  <i class="fas fa-balance-scale me-2"></i>Compliance
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'brokerage.view.php') ? 'active' : ''; ?>"
                  href="brokerage.view.php">
                  <i class="fas fa-briefcase me-2"></i>Brokerage
                </a>
              </li>
              <?php if (has_access('accounting')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo (
                    $current_page == 'accounting.view.php' ||
                    $current_page == 'accounting_users.view.php'
                  ) ? 'active' : ''; ?>" href="#" onclick="showAccountingModal(event)">
                    <i class="fas fa-calculator me-2"></i>Accounting
                  </a>
                </li>
              <?php endif; ?>
              <li class="nav-item">
                <a class="nav-link disabled" tabindex="-1" aria-disabled="true" style="pointer-events:none;opacity:0.5;">
                  <i class="fas fa-chart-line me-2"></i>Sales
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link disabled" tabindex="-1" aria-disabled="true" style="pointer-events:none;opacity:0.5;">
                  <i class="fas fa-bullhorn me-2"></i>Marketing
                </a>
              </li>
              <!-- Drivers Collapsible Start -->
              <?php if (has_access('driver_overview') || has_access('driver_profiles') || has_access('driver_logs')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo (
                    $current_page == 'add_driver_profile.view.php' ||
                    $current_page == 'driver_logs.view.php'
                  ) ? 'active' : ''; ?>" href="#driversMenu" data-bs-toggle="collapse" role="button" aria-expanded="<?php echo (
                         $current_page == 'add_driver_profile.view.php' ||
                         $current_page == 'driver_logs.view.php'
                       ) ? 'true' : 'false'; ?>" aria-controls="driversMenu">
                    <i class="fas fa-id-badge me-2"></i>Drivers
                  </a>
                  <div class="collapse <?php echo (
                    $current_page == 'add_driver_profile.view.php' ||
                    $current_page == 'driver_logs.view.php'
                  ) ? 'show' : ''; ?>" id="driversMenu">
                    <ul class="nav flex-column ps-4">
                      <?php if (has_access('driver_overview')): ?>
                        <li class="nav-item">
                          <a class="nav-link <?php echo ($current_page == 'driver_overview.view.php') ? 'active' : ''; ?>"
                            href="driver_overview.view.php">
                            <i class="fas fa-chart-bar me-2"></i>Overview
                          </a>
                        </li>
                      <?php endif; ?>
                      <?php if (has_access('driver_profiles')): ?>
                        <li class="nav-item">
                          <a class="nav-link <?php echo ($current_page == 'add_driver_profile.view.php') ? 'active' : ''; ?>"
                            href="driver_profile.view.php">
                            <i class="fas fa-user-plus me-2"></i>Driver Profiles
                          </a>
                        </li>
                      <?php endif; ?>
                      <?php if (has_access('driver_logs')): ?>
                        <li class="nav-item">
                          <a class="nav-link <?php echo ($current_page == 'driver_logs.view.php') ? 'active' : ''; ?>"
                            href="driver_logs.view.php">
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
      <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Communication</h6>
      </li>
      <?php if (has_access('announcement')): ?>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'announcement.view.php') ? 'active' : ''; ?>"
            href="announcement.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-bullhorn text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Post an Announcement</span>
          </a>
        </li>
      <?php endif; ?>
      <li class="nav-item">
        <a class="nav-link disabled" tabindex="-1" aria-disabled="true" style="pointer-events:none;opacity:0.5;">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center position-relative">
            <i class="fas fa-envelope text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">Messaging <span class="ms-2 text-warning" style="font-size:0.9em;">Coming
              Soon</span></span>
        </a>
      </li>

      <!-- RECOGNITION -->
      <?php if (has_access('hall_of_fame')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Recognition</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'hall_of_fame.view.php') ? 'active' : ''; ?>"
            href="hall_of_fame.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-trophy text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Hall of Fame</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- FILE MANAGER -->
      <?php if (has_access('file_manager') || has_access('files') || has_access('retrieval')): ?>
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
              <?php if (has_access('files')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'file_manager.view.php') ? 'active' : ''; ?>"
                    href="file_manager.view.php">
                    <i class="fas fa-folder-open me-2"></i>Files
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('retrieval')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'retrieval.view.php') ? 'active' : ''; ?>"
                    href="retrieval.view.php">
                    <i class="fas fa-download me-2"></i>Retrieval
                  </a>
                </li>
              <?php endif; ?>
            </ul>
          </div>
        </li>
      <?php endif; ?>

      <!-- SCHEDULE -->
      <?php if (has_access('schedule')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Schedule</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'scheduling.view.php') ? 'active' : ''; ?>"
            href="scheduling.view.php">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-calendar-alt text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">Schedule</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- REPORTS -->
      <?php if (has_access('reports')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Reports</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link disabled" tabindex="-1" aria-disabled="true" style="pointer-events:none;opacity:0.5;">
            <div
              class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
              <i class="fas fa-chart-pie text-dark"></i>
            </div>
            <span class="nav-link-text ms-1">
              Reports
              <span class="ms-2 text-warning" style="font-size:0.9em;">Coming Soon</span>
            </span>
          </a>
        </li>
      <?php endif; ?>

      <!-- SETTINGS -->
      <?php if (has_access('account_settings') || has_access('system_settings') || has_access('system_logs')): ?>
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
              <?php if (has_access('system_settings')): ?>
                <li class="nav-item">
                  <a class="nav-link <?php echo ($current_page == 'system_settings.view.php') ? 'active' : ''; ?>"
                    href="system_settings.view.php">
                    <i class="fas fa-cog me-2"></i>System Settings
                  </a>
                </li>
              <?php endif; ?>
              <?php if (has_access('system_logs')): ?>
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
      <?php if (has_access('quicklinks')): ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Other</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo ($current_page == 'quicklinks.view.php') ? 'active' : ''; ?>"
            href="quicklinks.view.php">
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

<?php include 'includes/safety_view_modal.php'; ?>
<?php include 'includes/dispatch_view_modal.php'; ?>
<?php include 'includes/accounting_view_modal.php'; ?>