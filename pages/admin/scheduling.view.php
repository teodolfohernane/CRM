<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';
require_once 'helper/present_gradients.php';

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../sign-in.php");
  exit();
}

// --- USER ACCESS CHECK ---
if (!has_access('schedule-admin')) {
  header("Location: forbidden.view.php");
  exit();
}


// Get current user info
$user_id = $_SESSION['admin_id'];
$user_type = 'super_admin'; // Since this is admin panel

$preset_gradients = get_preset_gradients();

$fc_events = [];
$stmt = $conn->prepare("
    SELECT s.*, 
  GROUP_CONCAT(CONCAT(u.id, ':', u.name, ':', u.profile_photo, ':', su.user_type) SEPARATOR '|') as users
FROM tbl_schedules s
LEFT JOIN tbl_schedule_users su ON s.id = su.schedule_id
LEFT JOIN (
    SELECT id, name, profile_photo, LOWER(user_type) as user_type FROM tbluser
    UNION ALL
    SELECT id, name, profile_photo, 'super_admin' as user_type FROM tbladmin
) u ON su.user_id = u.id AND LOWER(su.user_type) = u.user_type
GROUP BY s.id
ORDER BY s.date ASC
");
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $users = [];
  if ($row['users']) {
    foreach (explode('|', $row['users']) as $userStr) {
      $parts = explode(':', $userStr);
      $uid = $parts[0] ?? '';
      $uname = $parts[1] ?? '';
      $uphoto = $parts[2] ?? '';
      $utype = $parts[3] ?? '';
      $uphoto = trim($parts[2] ?? '');
      if (!empty($uphoto)) {
        if (!filter_var($uphoto, FILTER_VALIDATE_URL)) {
          $uphoto = '../../uploads/profile_photos/' . $uphoto;
        }
      } else {
        $uphoto = 'https://ui-avatars.com/api/?name=' . urlencode($uname);
      }
      $users[] = [
        'id' => $uid,
        'name' => $uname,
        'profile_photo' => $uphoto,
        'user_type' => $utype
      ];
    }
  }

  // Fetch creator info
  $creator_id = $row['created_by'];
  $creator = [
    'id' => $creator_id,
    'name' => '',
    'profile_photo' => '',
    'user_type' => ''
  ];

  // Try tbladmin first
  $stmt_creator = $conn->prepare("SELECT name, profile_photo, 'super_admin' as user_type FROM tbladmin WHERE id = ?");
  $stmt_creator->execute([$creator_id]);
  $creator_row = $stmt_creator->fetch(PDO::FETCH_ASSOC);

  if (!$creator_row) {
    $stmt_creator = $conn->prepare("SELECT name, profile_photo, user_type FROM tbluser WHERE id = ?");
    $stmt_creator->execute([$creator_id]);
    $creator_row = $stmt_creator->fetch(PDO::FETCH_ASSOC);
  }

  if ($creator_row) {
    $creator['name'] = $creator_row['name'];
    $profile_photo = trim($creator_row['profile_photo']);
    if (!empty($profile_photo)) {
      if (filter_var($profile_photo, FILTER_VALIDATE_URL)) {
        $creator['profile_photo'] = $profile_photo;
      } else {
        $creator['profile_photo'] = '../../uploads/profile_photos/' . $profile_photo;
      }
    } else {
      $creator['profile_photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($creator['name']);
    }
    $creator['user_type'] = $creator_row['user_type'];
  } else {
    $creator['name'] = 'Unknown';
    $creator['profile_photo'] = 'https://ui-avatars.com/api/?name=Unknown';
    $creator['user_type'] = '';
  }

  $is_creator = ($row['created_by'] == $user_id);

  $fc_events[] = [
    'id' => $row['id'],
    'title' => $row['title'],
    'start' => $row['date'] . ($row['start_time'] ? 'T' . $row['start_time'] : ''),
    'end' => $row['date'] . ($row['end_time'] ? 'T' . $row['end_time'] : ''),
    'allDay' => $row['all_day'] ? true : false,
    'event_color' => $row['event_color'] ?? $preset_gradients[0]['gradient'],
    'extendedProps' => [
      'users' => $users,
      'start_time' => $row['start_time'],
      'end_time' => $row['end_time'],
      'all_day' => $row['all_day'],
      'created_by' => $row['created_by'],
      'user_type' => $row['user_type'],
      'is_creator' => $is_creator,
      'creator' => $creator,
      'event_color' => $row['event_color'] ?? $preset_gradients[0]['gradient']
    ]
  ];
}

$fc_events_json = json_encode($fc_events, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <title>Schedules</title>

  <?php include 'includes/header_includes.php'; ?>
  <style>
    .fc .fc-button,
    .fc .fc-button-primary {
      background-color: var(--primary-color) !important;
      border-color: var(--primary-color) !important;
      color: #fff !important;
    }

    .fc .fc-button:disabled,
    .fc .fc-button-primary:disabled {
      background-color: #6c757d !important;
      border-color: #6c757d !important;
      color: #fff !important;
    }

    .fc .fc-button-active,
    .fc .fc-button-primary.fc-button-active {
      background-color: var(--primary-color) !important;
      border-color: var(--primary-color) !important;
      color: #fff !important;
    }

    .fc-event-title-container {
      min-width: 0;
    }

    .fc-event-custom-content {
      min-width: 0;
    }

    .fc-event {
      background: transparent !important;
      border: none !important;
      box-shadow: none !important;
    }

    .fc-event-custom-card {
      width: 100%;
      height: 100%;
      min-height: 100px;
      max-height: 100px;
      box-sizing: border-box;
      display: flex;
      flex-direction: column;
      border-radius: .5rem;
    }

    #calendar {
      width: 100%;
      max-width: 100%;
      overflow-x: hidden;
      min-width: 0;
    }

    .fc-event-custom-title {
      font-weight: 700;
      font-size: 1em;
      color: #222;
      padding-top: .3rem;
      padding-left: .5rem;
      line-height: 1.1;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 90%;
      cursor: pointer;
    }

    .fc-event-custom-time {
      color: #262525FF;
      font-size: 0.97em;
      padding-left: .5rem;
      margin-bottom: .8rem;
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .fc-event-custom-avatars {
      display: flex;
      align-items: center;
      padding-left: .5rem;
      margin-top: 1rem;
    }

    .fc-event-custom-avatar {
      width: 25px;
      height: 25px;
      border-radius: 50%;
      object-fit: cover;
      border: 1.5px solid #fff;
      margin-left: -10px;
      background: #eee;
      box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    }

    .fc-event-custom-avatar:first-child {
      margin-left: 0;
    }

    .fc-event-custom-more {
      font-size: 0.97em;
      color: #262525FF;
      margin-left: 7px;
      white-space: nowrap;
    }

    #creatorInfo {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 1rem;
    }

    #creatorAvatar {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      object-fit: cover;
      background: #eee;
    }

    #creatorName {
      font-weight: bold;
    }

    #assignedUsersPreview {
      max-width: 100%;
      overflow-x: visible;
      display: flex;
      flex-wrap: wrap !important;
      gap: 8px;
      padding-bottom: 4px;
    }

    #assignedUsersPreview .fc-event-custom-avatar,
    #assignedUsersPreview img,
    #assignedUsersPreview .user-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      object-fit: cover;
      border: 1.5px solid #fff;
      background: #eee;
      margin-left: 0;
    }


    .gradient-box.event-gradient-box {
      width: 38px;
      height: 38px;
      border-radius: 8px;
      cursor: pointer;
      border: 2px solid #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
      margin-right: 6px;
      margin-bottom: 6px;
      display: inline-block;
      transition: border 0.2s;
    }

    .gradient-box.event-gradient-box.selected {
      border: 2px solid #f97316;
      box-shadow: 0 0 0 2px #f9731633;
    }
  </style>
</head>


<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
  <?php include 'includes/sidenav.php'; ?>
  <?php include 'includes/floating_action_button.php'; ?>
  <?php include 'includes/note_notification.php'; ?>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <?php include 'includes/header.php'; ?>
    <div class="container-fluid py-4">
      <div class="row align-items-end mb-3">
        <div class="col-12 col-lg-auto">
          <nav aria-label="breadcrumb" class="asset-breadcrumb">
            <ol class="breadcrumb mb-1">
              <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
              <li class="breadcrumb-item"><a href="#">Scheduling</a></li>
              <li class="breadcrumb-item active" aria-current="page">Schedules</li>
            </ol>
          </nav>
        </div>
        <div class="col-12">
          <h2 class="page-title">Schedules</h2>
        </div>
      </div>
      <div class="row g-4">
        <div class="col-lg-12">
          <div id="calendar" class="bg-white rounded-xl shadow p-3"></div>
        </div>
      </div>

      <footer class="footer pt-3">
        <div class="container-fluid">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-lg-6 mb-lg-0 mb-4">
              <div class="copyright text-center text-sm text-muted text-lg-start">
                ©
                <script>
                  document.write(new Date().getFullYear())
                </script>
                Availability
              </div>
            </div>
          </div>
        </div>
      </footer>
    </div>
    </div>
  </main>

  <!-- Modal for Set/View Availability -->
  <?php include 'components/modals/event_modal.php'; ?>

  <!-- User Picker Modal -->
  <?php include 'components/modals/event_user_picker_modal.php'; ?>

  <!-- Theme Picker Modal -->
  <?php include 'components/modals/event_theme_picker_modal.php'; ?>


  <?php include 'components/modals/event_delete_modal.php'; ?>



  <?php include_once 'components/toast/toast.php'; ?>
  <script src="assets/js/TOAST.js"></script>
  <script>
    window.currentUserId = <?php echo json_encode($user_id); ?>;
    window.currentUserType = <?php echo json_encode(strtolower($user_type)); ?>;
    window.fc_events = <?php echo json_encode($fc_events); ?>;
    window.currentUserId = <?php echo json_encode($user_id); ?>;
    window.currentUserType = <?php echo json_encode(strtolower($user_type)); ?>;
    window.defaultEventColor = <?php echo json_encode($preset_gradients[0]['gradient']); ?>;
  </script>
  <script src="assets/js/schedule.js?v=<?php echo time(); ?>"></script>
  </body>


</html>