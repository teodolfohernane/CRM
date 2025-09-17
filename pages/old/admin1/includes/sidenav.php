<?php
$current_page = basename($_SERVER['PHP_SELF']);

$stmt = $conn->prepare("SELECT setting_value FROM tblsystem_settings WHERE setting_key = 'logo_url' LIMIT 1");
$stmt->execute();
$logo = $stmt->fetchColumn();
$profile_bg = $logo ? $logo : '../media/assetlogo-removebg-preview.png';

// --- Unread message count logic ---
$unread_message_count = 20;
// if (isset($_SESSION['user_id'])) {
//   $stmt = $conn->prepare("SELECT COUNT(*) FROM tblmessages WHERE recipient_id = ? AND is_read = 0");
//   $stmt->execute([$_SESSION['user_id']]);
//   $unread_message_count = $stmt->fetchColumn();
// }
?>
<aside
  class="sidenav custom-sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-3"
  id="sidenav-main">
  <div class="profile-header">
    <div class="profile-bg" style="background-image: url('<?php echo $profile_bg; ?>');"></div>
    <div class="profile-overlay"></div>
    <div class="profile-content">
      <div class="profile-img-wrapper" id="profile-img-wrapper"></div>
      <div class="profile-info">
        <div class="profile-name" id="profile-name"></div>
        <div class="profile-email" id="profile-email"></div>
      </div>
    </div>
  </div>
  <hr class="horizontal mt-0">
  <div class="collapse navbar-collapse w-auto" id="sidenav-collapse-main">
    <ul class="navbar-nav">

      <!-- ADMIN SECTION -->
      <li class="nav-item mt-2">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Admin</h6>
      </li>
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
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'users.view.php') ? 'active' : ''; ?>" href="users.view.php">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-users-cog text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">Users Management</span>
        </a>
      </li>

      <!-- SETTINGS SECTION -->
      <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Settings</h6>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'account_settings.view.php') ? 'active' : ''; ?>"
          href="account_settings.view.php">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-user-cog text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">Account Setting</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'system_settings.view.php') ? 'active' : ''; ?>"
          href="system_settings.view.php">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-cog text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">System Settings</span>
        </a>
      </li>

      <!-- DEPARTMENT MANAGEMENT -->
      <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Departments</h6>
      </li>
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
            <li class="nav-item">
              <a class="nav-link disabled" tabindex="-1" aria-disabled="true" style="pointer-events:none;opacity:0.5;">
                <i class="fas fa-truck me-2"></i>Dispatch
              </a>
            </li>
            <!-- Safety triggers modal before navigation -->
            <li class="nav-item">
              <a class="nav-link <?php echo ($current_page == 'safety.view.php') ? 'active' : ''; ?>" href="#"
                onclick="showSafetyModal(event)">
                <i class="fas fa-tape me-2"></i><!-- Police line icon -->
                Safety
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link disabled" tabindex="-1" aria-disabled="true" style="pointer-events:none;opacity:0.5;">
                <i class="fas fa-calculator me-2"></i>Accounting
              </a>
            </li>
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
                  <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'add_driver_profile.view.php') ? 'active' : ''; ?>"
                      href="add_driver_profile.view.php">
                      <i class="fas fa-user-plus me-2"></i>Driver Profiles
                    </a>
                  </li>
                  <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'driver_logs.view.php') ? 'active' : ''; ?>"
                      href="driver_logs.view.php">
                      <i class="fas fa-clipboard-list me-2"></i>Driver Logs
                    </a>
                  </li>
                </ul>
              </div>
            </li>
            <!-- Drivers Collapsible End -->
          </ul>
        </div>
      </li>

      <!-- COMMUNICATION -->
      <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Communication</h6>
      </li>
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
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'messaging.view.php') ? 'active' : ''; ?>"
          href="messaging.view.php">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center position-relative">
            <i class="fas fa-envelope text-dark"></i>
            <?php if ($unread_message_count > 0): ?>
              <span class="badge-message-count"><?php echo $unread_message_count; ?></span>
            <?php endif; ?>
          </div>
          <span class="nav-link-text ms-1">Messaging</span>
        </a>
      </li>

      <!-- RECOGNITION -->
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

      <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">File Manager</h6>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'file_manager.view.php') ? 'active' : ''; ?>"
          href="file_manager.view.php">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-folder text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">Files</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'retrieval.view.php') ? 'active' : ''; ?>"
          href="retrieval.view.php">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-download text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">Retrieval</span>
        </a>
      </li>

      <!-- SCHEDULE -->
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
          <span class="nav-link-text ms-1">Availability | Schedule</span>
        </a>
      </li>

      <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">Reports</h6>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == 'reports.view.php') ? 'active' : ''; ?>"
          href="reports.view.php">
          <div
            class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-chart-pie text-dark"></i>
          </div>
          <span class="nav-link-text ms-1">Reports</span>
        </a>
      </li>

      <!-- OTHER -->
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
      <li class="nav-item">
        <a class="nav-link <?php echo ($current_page == '../../logout.php') ? 'active' : ''; ?>" href="../../logout.php">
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

<div class="modal fade" id="safetyViewModal" tabindex="-1" aria-labelledby="safetyViewModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="safetyViewModalLabel">Choose View Mode</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <button class="btn btn-success w-100 mb-2" onclick="window.location.href='safety_admin_overview.view.php'">
          <i class="fas fa-eye m  e-2"></i>Admin Overview
        </button>
        <button class="btn btn-info w-100" onclick="window.location.href='safety_user_select.view.php'">
          <i class="fas fa-user-check me-2"></i>User Records
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  // Show modal when Safety is clicked
  function showSafetyModal(e) {
    e.preventDefault();
    var modal = new bootstrap.Modal(document.getElementById('safetyViewModal'));
    modal.show();
  }

  fetch('../admin/api/session_info.php')
    .then(res => res.json())
    .then(data => {
      if (data.status === 'success') {
        document.getElementById('profile-name').textContent = data.admin.name;
        document.getElementById('profile-email').textContent = data.admin.email;
        const wrapper = document.getElementById('profile-img-wrapper');
        wrapper.innerHTML = '';
        if (data.admin.profile_photo) {
          const img = document.createElement('img');
          img.src = '../media/' + data.admin.profile_photo;
          img.alt = 'Profile';
          img.className = 'profile-img';
          img.onerror = function () {
            wrapper.innerHTML = `<div class="profile-img d-flex align-items-center justify-content-center bg-secondary" style="width:100%;height:100%;">
              <i class="fas fa-user fa-2x text-white"></i>
            </div>`;
          };
          wrapper.appendChild(img);
        } else {
          wrapper.innerHTML = `<div class="profile-img d-flex align-items-center justify-content-center bg-secondary" style="width:100%;height:100%;">
            <i class="fas fa-user fa-2x text-white"></i>
          </div>`;
        }
      } else {
        document.getElementById('profile-name').textContent = 'Not logged in';
        document.getElementById('profile-email').textContent = '';
        document.getElementById('profile-img-wrapper').innerHTML = `<div class="profile-img d-flex align-items-center justify-content-center bg-secondary" style="width:100%;height:100%;">
          <i class="fas fa-user fa-2x text-white"></i>
        </div>`;
      }
    })
    .catch(() => {
      document.getElementById('profile-name').textContent = 'Error';
      document.getElementById('profile-email').textContent = '';
      document.getElementById('profile-img-wrapper').innerHTML = `<div class="profile-img d-flex align-items-center justify-content-center bg-secondary" style="width:100%;height:100%;">
        <i class="fas fa-user fa-2x text-white"></i>
      </div>`;
    });
</script>

<style>
  .profile-header {
    position: relative;
    height: auto;
    min-height: 180px;
    color: white;
    overflow: hidden;
    padding: 1.5rem 1rem;
    display: flex;
    flex-direction: column;
  }

  .profile-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    z-index: 0;
  }

  .profile-overlay {
    position: absolute;
    inset: 0;
    background: rgba(20, 20, 20, 0.40);
    backdrop-filter: blur(1px);
    -webkit-backdrop-filter: blur(1px);

    z-index: 1;
  }

  .profile-content {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }

  .profile-img-wrapper {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    overflow: hidden;
    border: 2px solid white;
    margin-bottom: 1rem;
    flex-shrink: 0;
  }

  .profile-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .profile-info {
    display: flex;
    flex-direction: column;
    max-width: 200px;
    word-break: break-word;
  }

  .profile-name {
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.2;
  }

  .profile-email {
    font-size: 0.8rem;
    opacity: 0.85;
    line-height: 1.2;
  }

  .sidenav.custom-sidenav {
    height: 100vh;
    overflow-y: auto;
    overflow-x: hidden;
    padding-bottom: 3rem;
  }

  .sidenav .collapse.navbar-collapse {
    max-height: none !important;
    height: auto !important;
    overflow: visible !important;
  }

  #systemManagementMenu {
    transition: height 0.2s;
  }

  #systemManagementMenu.show {
    display: block !important;
  }

  #systemManagementMenu {
    display: none;
  }

  .nav-link-text {
    font-size: 0.7rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .badge-message-count {
    position: absolute;
    top: -6px;
    right: -6px;
    background: #f97316;
    color: #fff;
    font-size: 0.75em;
    font-weight: bold;
    padding: 2px 7px;
    border-radius: 12px;
    min-width: 22px;
    text-align: center;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.10);
    z-index: 2;
    border: 2px solid #fff;
    line-height: 1.2;
  }
</style>