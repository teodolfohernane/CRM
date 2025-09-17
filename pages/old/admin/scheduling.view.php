<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'includes/functions.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
  header("Location: sign-in.php");
  exit();
}

// --- USER ACCESS CHECK ---
if (!has_access('schedule')) {
  header("Location: forbidden.view.php");
  exit();
}


if (!isset($_SESSION['initiated'])) {
  session_regenerate_id(true);
  $_SESSION['initiated'] = true;
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

if (!isset($pdo)) {
  $pdo = $conn;
}

// --- PRESET GRADIENTS ---
$preset_gradients = [
  ["name" => "Blue Sky", "gradient" => "linear-gradient(135deg, #e3f0ff 0%, #c9e6ff 100%)"],
  ["name" => "Fresh Green", "gradient" => "linear-gradient(135deg, #e6ffe9 0%, #c6f7d4 100%)"],
  ["name" => "Lavender Dream", "gradient" => "linear-gradient(135deg, #f3e6ff 0%, #e0c6f7 100%)"],
  ["name" => "Peach", "gradient" => "linear-gradient(135deg, #fff3e6 0%, #ffe0c6 100%)"],
  ["name" => "Mint", "gradient" => "linear-gradient(135deg, #e6fff7 0%, #c6f7e7 100%)"],
  ["name" => "Sunny", "gradient" => "linear-gradient(135deg, #fffbe6 0%, #fff3c6 100%)"],
  ["name" => "Rose Blue", "gradient" => "linear-gradient(135deg, #f7cac9 0%, #92a8d1 100%)"],
  ["name" => "Sunset", "gradient" => "linear-gradient(135deg, #f9d423 0%, #ff4e50 100%)"],
  ["name" => "Ocean", "gradient" => "linear-gradient(135deg, #2193b0 0%, #6dd5ed 100%)"],
  ["name" => "Purple Bliss", "gradient" => "linear-gradient(135deg, #360033 0%, #0b8793 100%)"],
  ["name" => "Fire", "gradient" => "linear-gradient(135deg, #ff512f 0%, #dd2476 100%)"],
  ["name" => "Emerald", "gradient" => "linear-gradient(135deg, #348f50 0%, #56b4d3 100%)"],
  ["name" => "Candy", "gradient" => "linear-gradient(135deg, #ffb347 0%, #ffcc33 100%)"],
  ["name" => "Aqua", "gradient" => "linear-gradient(135deg, #43cea2 0%, #185a9d 100%)"],
  ["name" => "Pink Lemonade", "gradient" => "linear-gradient(135deg, #ffafbd 0%, #ffc3a0 100%)"]
];

$fc_events = [];
$stmt = $pdo->prepare("
    SELECT s.*, 
  GROUP_CONCAT(CONCAT(u.id, ':', u.name, ':', u.profile_photo, ':', su.user_type) SEPARATOR '|') as users
FROM tbl_schedules s
LEFT JOIN tbl_schedule_users su ON s.id = su.schedule_id
LEFT JOIN (
    SELECT id, name, profile_photo, LOWER(user_type) as user_type FROM tbluser
    UNION ALL
    SELECT id, name, profile_photo, 'admin' as user_type FROM tbladmin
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
      $uphoto = trim($uphoto);
      if (empty($uphoto)) {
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
  $creator_type = strtolower($row['user_type']);
  $creator = [
    'id' => $creator_id,
    'name' => '',
    'profile_photo' => '',
    'user_type' => $creator_type
  ];
  if ($creator_type === 'admin') {
    $stmt_creator = $pdo->prepare("SELECT name, profile_photo FROM tbladmin WHERE id = ?");
  } else {
    $stmt_creator = $pdo->prepare("SELECT name, profile_photo FROM tbluser WHERE id = ?");
  }
  $stmt_creator->execute([$creator_id]);
  $creator_row = $stmt_creator->fetch(PDO::FETCH_ASSOC);
  if ($creator_row) {
    $creator['name'] = $creator_row['name'];
    $creator['profile_photo'] = trim($creator_row['profile_photo']);
    if (empty($creator['profile_photo'])) {
      $creator['profile_photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($creator['name']);
    }
  } else {
    $creator['name'] = 'Unknown';
    $creator['profile_photo'] = 'https://ui-avatars.com/api/?name=Unknown';
  }

  // Determine if the current user is the creator (check both id and user_type)
  $is_creator = ($row['created_by'] == $user_id && strtolower($row['user_type']) == strtolower($user_type));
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
      <div class="row mb-4">
        <div class="hero">
          <h2>Manage Schedules</h2>
          <p class="mb-0">
            Manage all schedules in your organization.
          </p>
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
  </main>

  <!-- Modal for Set/View Availability -->
  <?php include 'components/modals/event_modal.php'; ?>

  <!-- User Picker Modal -->
  <?php include 'components/modals/event_user_picker_modal.php'; ?>

  <!-- Theme Picker Modal -->
  <?php include 'components/modals/event_theme_picker_modal.php'; ?>


  <?php include 'components/modals/event_delete_modal.php'; ?>


  <script>
    window.currentUserId = <?php echo json_encode($user_id); ?>;
    window.currentUserType = <?php echo json_encode(strtolower($user_type)); ?>;
    window.fc_events = <?php echo json_encode($fc_events); ?>;
    window.currentUserId = <?php echo json_encode($user_id); ?>;
    window.currentUserType = <?php echo json_encode(strtolower($user_type)); ?>;
    window.defaultEventColor = <?php echo json_encode($preset_gradients[0]['gradient']); ?>;
  </script>
  <?php include_once 'components/toast/toast.php'; ?>
  <script src="assets/js/TOAST.js"></script>
  <script src="assets/js/schedule.js"></script>
  </body>


</html>