<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
  header("Location: sign-in.php");
  exit();
}
// --- USER ACCESS CHECK ---
if (!has_access('hall_of_fame')) {
  header("Location: forbidden.view.php");
  exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Add Entry
  if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $user_id = intval($_POST['user_id']);
    $badge_name = trim($_POST['badge_name']);
    $badge_color = trim($_POST['badge_color']);
    $bg_gradient = trim($_POST['bg_gradient']);
    $avatar_border = trim($_POST['avatar_border']);
    $stmt = $conn->prepare("INSERT INTO tbl_hof (user_id, badge_name, badge_color, card_bg_color, avatar_border, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$user_id, $badge_name, $badge_color, $bg_gradient, $avatar_border]);
    header("Location: hall_of_fame.view.php?success=added");
    exit;
  }
  // Edit Entry
  if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['hof_id']);
    $user_id = intval($_POST['user_id']);
    $badge_name = trim($_POST['badge_name']);
    $badge_color = trim($_POST['badge_color']);
    $bg_gradient = trim($_POST['bg_gradient']);
    $avatar_border = trim($_POST['avatar_border']);
    $stmt = $conn->prepare("UPDATE tbl_hof SET user_id=?, badge_name=?, badge_color=?, card_bg_color=?, avatar_border=? WHERE id=?");
    $stmt->execute([$user_id, $badge_name, $badge_color, $bg_gradient, $avatar_border, $id]);
    header("Location: hall_of_fame.view.php?success=edited");
    exit;
  }
  // Delete Entry
  if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['hof_id']);
    $stmt = $conn->prepare("DELETE FROM tbl_hof WHERE id=?");
    $stmt->execute([$id]);
    header("Location: hall_of_fame.view.php?success=deleted");
    exit;
  }
  // Upload Avatar Border
  if (isset($_POST['action']) && $_POST['action'] === 'upload_border' && isset($_FILES['border_image'])) {
    $file = $_FILES['border_image'];
    if ($file['error'] === 0 && $file['type'] === 'image/png') {
      $target = '../../media/avatar_borders/' . uniqid('border_') . '.png';
      if (move_uploaded_file($file['tmp_name'], $target)) {
        $stmt = $conn->prepare("INSERT INTO tbl_avatar_borders (border_path, border_name) VALUES (?, ?)");
        $border_name = $_POST['border_name'] ?: 'Custom Border';
        $stmt->execute([$target, $border_name]);
        header("Location: hall_of_fame.view.php?success=border_uploaded");
        exit;
      }
    }
  }
}

$hof_entries = [];
$res = $conn->query("SELECT h.*, u.name, u.department, u.profile_photo FROM tbl_hof h JOIN tbluser u ON h.user_id = u.id ORDER BY h.created_at DESC");
while ($row = $res->fetch(PDO::FETCH_ASSOC))
  $hof_entries[] = $row;

$users = [];
$res = $conn->query("SELECT id, name, department, profile_photo FROM tbluser ORDER BY name ASC");
while ($row = $res->fetch(PDO::FETCH_ASSOC))
  $users[] = $row;

$avatar_borders = [];
$res = $conn->query("SELECT id, border_path, border_name FROM  tbl_avatar_borders
 ORDER BY id ASC");
while ($row = $res->fetch(PDO::FETCH_ASSOC))
  $avatar_borders[] = $row;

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

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>AssetCorp Hall Of Fame</title>
  <style>
    .hof-card-actions {
      position: absolute;
      top: 12px;
      right: 12px;
      z-index: 10;
    }

    .hof-card-avatar-border {
      position: absolute;
      left: 0;
      top: 0;
      width: 120px;
      height: 120px;
      z-index: 1;
      pointer-events: none;
    }

    .gradient-box {
      width: 38px;
      height: 38px;
      border-radius: 8px;
      margin: 0 6px 6px 0;
      display: inline-block;
      cursor: pointer;
      border: 2px solid #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
    }

    .gradient-box.selected {
      border: 2px solid #007bff;
    }

    .avatar-border-thumb {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      object-fit: cover;
      margin: 0 6px 6px 0;
      border: 2px solid #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
      cursor: pointer;
    }

    .avatar-border-thumb.selected {
      border: 2px solid #007bff;
    }

    .badge-preview {
      display: block;
      margin: 0.7rem auto 0 auto;
      background: var(--hof-card-badge, #007bff);
      color: #fff;
      font-size: 0.7rem;
      font-style: italic;
      font-weight: 400;
      border-radius: 1rem;
      padding: 0.18rem 0.8rem;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
      text-transform: none;
      text-align: center;
      max-width: 100%;
    }

    .modal-preview-card {
      border-radius: 1.2rem;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.10);
      border: none;
      width: 250px;
      display: flex;
      flex-direction: column;
      align-items: center;
      overflow: hidden;
      padding: 1.2rem 1rem 1.5rem 1rem;
      position: relative;
      min-height: 320px;
      transition: transform 0.18s;
    }



    .modal-preview-avatar-wrap {
      position: relative;
      width: 120px;
      height: 120px;
      margin: 0 auto 0.7rem auto;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .modal-preview-avatar-border {
      position: absolute;
      left: 0;
      top: 0;
      width: 120px;
      height: 120px;
      z-index: 1;
      pointer-events: none;
    }

    .modal-preview-avatar-img {
      position: absolute;
      left: 50%;
      top: 50%;
      width: 70px;
      height: 70px;
      border-radius: 50%;
      object-fit: cover;
      transform: translate(-50%, -50%);
      z-index: 2;
      background: #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
    }

    .hof-main-board {
      display: flex;
      flex-wrap: wrap;
      gap: 0;
    }

    .hof-side-panel {
      /* background: linear-gradient(135deg, #1a76bf 50%, #7ac354 100%); */
      color: #fff;
      min-width: 340px;
      max-width: 400px;
      flex: 0 0 340px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-start;
      padding: 3rem 2rem 2rem 2rem;
      border-radius: 2rem 0 0 2rem;
      position: relative;
      z-index: 2;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.13);
    }

    .hof-side-panel .company-logo {
      width: 150px;
      height: 150px;
      object-fit: contain;
      background: #fff;
      border-radius: 50%;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.13);
      margin-bottom: 1.5rem;
      border: 3px solid #fff;
    }

    .hof-side-panel .side-title {
      font-size: 2.5rem;
      font-weight: 900;
      letter-spacing: 2px;
      margin-bottom: 0rem;
      text-transform: uppercase;
      line-height: 1.1;
    }

    .hof-side-panel .side-sub {
      font-size: 2rem;
      font-weight: 700;
      color: #ffd700;
      margin-bottom: 2rem;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    .hof-side-panel .side-desc {
      font-size: 1.05rem;
      color: #000;
      margin-bottom: 2rem;
      margin-top: 1.5rem;
      line-height: 1.5;
      text-align: left;
      opacity: 0.95;
    }

    .hof-side-panel .side-year {
      font-size: 1.2rem;
      font-weight: 600;
      color: #FFC524FF;
      margin-bottom: 0.5rem;
      letter-spacing: 1px;
    }

    .hof-board-panel {
      flex: 1 1 0;
      background: transparent;
      padding: 2.5rem 1rem 2rem 1rem;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      justify-content: flex-start;
      min-width: 0;
    }

    .hof-board-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: #222;
      letter-spacing: 1px;
      text-shadow: 0 2px 8px rgba(0, 0, 0, 0.13);
    }

    .hof-board-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 2.2rem 1.5rem;
      width: 100%;
      justify-items: center;
    }

    .hof-card {
      background: var(--hof-card-gradient, #fff);
      border-radius: 1.2rem;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.10);
      border: none;
      width: 250px;
      display: flex;
      flex-direction: column;
      align-items: center;
      overflow: hidden;
      padding: 1.2rem 1rem 1.5rem 1rem;
      position: relative;
      min-height: 320px;
      transition: transform 0.18s;
    }

    .hof-card:hover {
      transform: translateY(-6px) scale(1.03);
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.13);
    }


    .hof-card-img-wrap {
      position: relative;
      width: 120px;
      height: 120px;
      margin: 0 auto 0.7rem auto;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      overflow: visible;
      background: none !important;
      border: none;
    }

    .hof-card-img {
      position: absolute;
      left: 50%;
      top: 50%;
      width: 70px;
      height: 70px;
      border-radius: 50%;
      object-fit: cover;
      transform: translate(-50%, -50%);
      z-index: 2;
      background: #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
    }

    .hof-card-label {
      font-weight: 800;
      font-size: 1rem;
      color: #222;
      margin-bottom: 0.2rem;
      text-align: center;
      letter-spacing: 0.5px;
      text-transform: capitalize;
    }

    .hof-card-title {
      font-size: .9rem;
      color: var(--hof-card-color, #007bff);
      margin-bottom: 1rem;
      font-weight: 600;
      text-align: center;
      letter-spacing: 0.2px;
    }


    .hof-card-category-badge {
      display: block;
      margin: 0.7rem auto 0 auto;
      background: var(--hof-card-badge, #007bff);
      color: #fff;
      font-size: 0.7rem;
      font-style: italic;
      font-weight: 400;
      border-radius: 1rem;
      padding: 0.18rem 0.8rem;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
      text-transform: none;
      text-align: center;
      max-width: 100%;
    }

    @media (max-width: 900px) {
      .hof-main-board {
        flex-direction: column;
      }

      .hof-side-panel {
        border-radius: 2rem 2rem 0 0;
        min-width: 0;
        max-width: 100%;
        width: 100%;
        flex: none;
        margin-bottom: 2rem;
        padding: 2rem 1rem 1.5rem 1rem;
      }

      .hof-board-panel {
        padding: 1.5rem 0.5rem 2rem 0.5rem;
      }
    }

    @media (max-width: 600px) {
      .hof-board-grid {
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1.2rem 0.5rem;
      }



    }

    .autocomplete-suggestions {
      position: absolute;
      background: #fff;
      border: 1px solid #eee;
      z-index: 1000;
      width: 100%;
      max-height: 180px;
      overflow-y: auto;
      border-radius: 8px;
      box-shadow: 0 2px 8px #0001;
    }

    .autocomplete-suggestion {
      padding: 8px 12px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .autocomplete-suggestion:hover {
      background: #f3e8ff;
    }

    .autocomplete-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      object-fit: cover;
      border: 1px solid #eee;
      background: #eee;
    }
  </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
  </body>
  <?php include 'includes/header_includes.php'; ?>
  <?php include 'includes/sidenav.php'; ?>
  <?php include 'includes/floating_action_button.php'; ?>
  <?php include 'includes/note_notification.php'; ?>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg" style="background:transparent;">
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid py-4">
      <div class="hof-main-board">
        <div class="hof-side-panel">
          <img src="../../media/asset-corp.png" class="company-logo" alt="AssetCorp Logo">
          <div class="side-title">ASSETCORP</div>
          <div class="side-sub">HALL OF FAME</div>
          <div class="side-desc">
            The AssetCorp Hall of Fame recognizes individuals who have made outstanding contributions to our company.
            Hall of Fame members are selected for their excellence, dedication, and positive impact on our organization
            and community.
          </div>
        </div>
        <div class="hof-board-panel">
          <div class="hof-board-title" style="text-align:center; margin-top:-2.5rem;">
            Hall of Fame
          </div>
          <div class="w-100 d-flex justify-content-end mb-4">
            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addHofModal">
              <i class="fa fa-plus"></i> Add Hall of Fame Entry
            </button>
          </div>
          <div class="hof-board-grid">
            <?php foreach ($hof_entries as $entry): ?>
              <div class="hof-card"
                style="--hof-card-gradient: <?= htmlspecialchars($entry['card_bg_color']) ?>; --hof-card-color: <?= htmlspecialchars($entry['badge_color']) ?>; --hof-card-badge: <?= htmlspecialchars($entry['badge_color']) ?>;"
                data-hof='<?= htmlspecialchars(json_encode($entry), ENT_QUOTES, 'UTF-8') ?>'
                data-hof-id="<?= $entry['id'] ?>">

                <div class="hof-card-img-wrap">
                  <?php if ($entry['avatar_border']): ?>
                    <img src="<?= htmlspecialchars($entry['avatar_border']) ?>" class="hof-card-avatar-border" alt="Border">
                  <?php endif; ?>
                  <img src="<?= htmlspecialchars($entry['profile_photo'] ?: '../../media/asset-corp.png') ?>"
                    class="hof-card-img" alt="<?= htmlspecialchars($entry['name']) ?>">
                </div>
                <div class="hof-card-label"><?= htmlspecialchars($entry['name']) ?></div>
                <div class="hof-card-title"><?= htmlspecialchars($entry['department']) ?></div>
                <span class="hof-card-category-badge" style="background:<?= htmlspecialchars($entry['badge_color']) ?>">
                  "<?= htmlspecialchars($entry['badge_name']) ?>"
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <footer class="footer pt-3">
      <div class="container-fluid">
        <div class="row align-items-center justify-content-lg-between">
          <div class="col-lg-6 mb-lg-0 mb-4">
            <div class="copyright text-center text-sm text-muted text-lg-start">
              ©
              <script>document.write(new Date().getFullYear())</script> AssetCorp Hall Of Fame
            </div>
          </div>
        </div>
      </div>
    </footer>

    <div class="modal fade" id="editHofModal" tabindex="-1" aria-labelledby="editHofModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" enctype="multipart/form-data" class="modal-content" id="editHofForm">
          <input type="hidden" name="action" value="edit">
          <input type="hidden" name="hof_id" id="edit_hof_id">
          <div class="modal-header">
            <h5 class="modal-title" id="editHofModalLabel">Edit Hall of Fame Entry</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row">
            <div class="col-md-6">
              <label class="form-label">User</label>
              <div class="position-relative mb-2">
                <input type="text" class="form-control" id="editHofUserSearchInput" placeholder="Search user..."
                  autocomplete="off">
                <input type="hidden" name="user_id" id="editHofUserId" required>
                <div id="editHofUserSuggestions" class="autocomplete-suggestions" style="display:none;"></div>
              </div>
              <label class="form-label mt-2">Badge Name</label>
              <input type="text" name="badge_name" class="form-control mb-2" id="edit_badge_name" maxlength="32"
                required>
              <label class="form-label mt-2">Badge Color</label>
              <input type="color" name="badge_color" class="form-control form-control-color mb-2" id="edit_badge_color"
                value="#007bff" style="width: 60px;">
              <label class="form-label mt-2">Background Gradient</label>
              <div class="mb-2 d-flex flex-wrap" style="gap: 0.5rem;">
                <?php foreach ($preset_gradients as $g): ?>
                  <div style="display:inline-block;text-align:center;">
                    <span class="gradient-box edit-gradient-box" data-gradient="<?= htmlspecialchars($g['gradient']) ?>"
                      style="background:<?= $g['gradient'] ?>"></span>
                    <div style="font-size:0.75em;line-height:1.1;max-width:70px;word-break:break-word;">
                      <?= htmlspecialchars($g['name']) ?>
                    </div>
                  </div>
                <?php endforeach; ?>
                <input type="text" name="bg_gradient" id="edit_bg_gradient" class="form-control mt-2"
                  placeholder="Or paste custom CSS gradient">
              </div>
              <label class="form-label mt-2">Avatar Border</label>
              <div class="mb-2">
                <?php foreach ($avatar_borders as $b): ?>
                  <img src="<?= htmlspecialchars($b['border_path']) ?>"
                    class="avatar-border-thumb edit-avatar-border-thumb"
                    data-border="<?= htmlspecialchars($b['border_path']) ?>"
                    title="<?= htmlspecialchars($b['border_name']) ?>">
                <?php endforeach; ?>
                <input type="hidden" name="avatar_border" id="edit_avatar_border">
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2 openUploadBorderModal">
                  <i class="fa fa-upload"></i> Upload New Border
                </button>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Live Preview</label>
              <div class="modal-preview-card" id="edit_preview_card">
                <div class="modal-preview-avatar-wrap" style="position:relative; width:120px; height:120px;">
                  <img src="" class="modal-preview-avatar-border" id="edit_preview_border"
                    style="position:absolute; left:0; top:0; width:120px; height:120px; z-index:1; display:none;">
                  <img src="" class="modal-preview-avatar-img" id="edit_preview_avatar"
                    style="position:absolute; left:50%; top:50%; width:70px; height:70px; border-radius:50%; object-fit:cover; transform:translate(-50%, -50%); z-index:2; background:#fff;">
                </div>
                <div class="hof-card-label" id="edit_preview_name">Name</div>
                <div class="hof-card-title" id="edit_preview_dept">Department</div>
                <span class="badge-preview" id="edit_preview_badge" style="background:#007bff;">"<i>Badge</i>"</span>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success">Save Changes</button>
              <button type="button" class="btn btn-danger" id="deleteHofBtn">Delete</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
      </div>
    </div>

  </main>

  <!-- Add Modal -->
  <div class="modal fade" id="addHofModal" tabindex="-1" aria-labelledby="addHofModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <form method="post" enctype="multipart/form-data" class="modal-content" id="addHofForm">
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
          <h5 class="modal-title" id="addHofModalLabel">Add Hall of Fame Entry</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body row">
          <div class="col-md-6">
            <label class="form-label">User</label>
            <div class="position-relative mb-2">
              <input type="text" class="form-control" id="hofUserSearchInput" placeholder="Search user..."
                autocomplete="off">
              <input type="hidden" name="user_id" id="hofUserId" required>
              <div id="hofUserSuggestions" class="autocomplete-suggestions" style="display:none;"></div>
            </div>
            <select name="user_id" class="form-select mb-2" id="add_user_id" required>
              <option value="">Select User</option>
              <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>" data-name="<?= htmlspecialchars($u['name']) ?>"
                  data-dept="<?= htmlspecialchars($u['department']) ?>"
                  data-photo="<?= htmlspecialchars($u['profile_photo']) ?>">
                  <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['department']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <label class="form-label mt-2">Badge Name</label>
            <input type="text" name="badge_name" class="form-control mb-2" id="add_badge_name" maxlength="32" required>
            <label class="form-label mt-2">Badge Color</label>
            <input type="color" name="badge_color" class="form-control form-control-color mb-2" id="add_badge_color"
              value="#007bff" style="width: 60px;">
            <label class="form-label mt-2">Background Gradient</label>
            <div class="mb-2 d-flex flex-wrap" style="gap: 0.5rem;">
              <?php foreach ($preset_gradients as $g): ?>
                <div style="display:inline-block;text-align:center;">
                  <span class="gradient-box" data-gradient="<?= htmlspecialchars($g['gradient']) ?>"
                    style="background:<?= $g['gradient'] ?>"></span>
                  <div style="font-size:0.75em;line-height:1.1;max-width:70px;word-break:break-word;">
                    <?= htmlspecialchars($g['name']) ?>
                  </div>
                </div>
              <?php endforeach; ?>
              <input type="text" name="bg_gradient" id="add_bg_gradient" class="form-control mt-2"
                placeholder="Or paste custom CSS gradient"
                value="<?= htmlspecialchars($preset_gradients[0]['gradient']) ?>">
            </div>
            <label class="form-label mt-2">Avatar Border</label>
            <div class="mb-2">
              <?php foreach ($avatar_borders as $b): ?>
                <img src="<?= htmlspecialchars($b['border_path']) ?>" class="avatar-border-thumb"
                  data-border="<?= htmlspecialchars($b['border_path']) ?>"
                  title="<?= htmlspecialchars($b['border_name']) ?>">
              <?php endforeach; ?>
              <input type="hidden" name="avatar_border" id="add_avatar_border">
              <button type="button" class="btn btn-sm btn-outline-secondary mt-2 openUploadBorderModal">
                <i class="fa fa-upload"></i> Upload New Border
              </button>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Live Preview</label>
            <div class="modal-preview-card" id="add_preview_card"
              style="background:<?= htmlspecialchars($preset_gradients[0]['gradient']) ?>">
              <div class="modal-preview-avatar-wrap" style="position:relative; width:120px; height:120px;">
                <img src="" class="modal-preview-avatar-border" id="add_preview_border"
                  style="position:absolute; left:0; top:0; width:120px; height:120px; z-index:1; display:none;">
                <img src="" class="modal-preview-avatar-img" id="add_preview_avatar"
                  style="position:absolute; left:50%; top:50%; width:70px; height:70px; border-radius:50%; object-fit:cover; transform:translate(-50%, -50%); z-index:2; background:#fff;">
              </div>
              <div class="hof-card-label" id="add_preview_name">Name</div>
              <div class="hof-card-title" id="add_preview_dept">Department</div>
              <span class="badge-preview" id="add_preview_badge" style="background:#007bff;">"<i>Badge</i>"</span>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-success">Add Entry</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
      </form>
    </div>
  </div>

  <div class="modal fade" id="uploadBorderModal" tabindex="-1" aria-labelledby="uploadBorderModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" enctype="multipart/form-data" class="modal-content">
        <input type="hidden" name="action" value="upload_border">
        <div class="modal-header">
          <h5 class="modal-title" id="uploadBorderModalLabel">Upload Avatar Border (PNG)</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Border Name</label>
          <input type="text" name="border_name" class="form-control mb-2" maxlength="32">
          <label class="form-label">PNG Image</label>
          <input type="file" name="border_image" class="form-control" accept="image/png" required>
          <div class="form-text">Recommended: 70x70px PNG with transparent background.</div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Upload</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  </body>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      // --- User Autocomplete for Hall of Fame Add Modal ---
      const hofUsers = <?php echo json_encode($users); ?>;
      const hofUserInput = document.getElementById('hofUserSearchInput');
      const hofUserId = document.getElementById('hofUserId');
      const hofUserSuggestions = document.getElementById('hofUserSuggestions');
      const addUserSelect = document.getElementById('add_user_id');

      function renderHofUserSuggestions(val) {
        let html = '';
        let filtered = hofUsers.filter(u =>
          u.name.toLowerCase().includes(val.toLowerCase()) ||
          (u.department && u.department.toLowerCase().includes(val.toLowerCase()))
        );
        filtered.forEach(u => {
          html += `<div class="autocomplete-suggestion" data-id="${u.id}" data-name="${u.name}" data-dept="${u.department || ''}" data-photo="${u.profile_photo || ''}">
          <img src="${u.profile_photo ? '../uploads/profile/' + u.profile_photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(u.name)}" class="autocomplete-avatar">
          <span>${u.name} <small class="text-muted">${u.department || ''}</small></span>
        </div>`;
        });
        hofUserSuggestions.innerHTML = html || '<div class="autocomplete-suggestion">No user found.</div>';
        hofUserSuggestions.style.display = html ? 'block' : 'none';
      }

      hofUserInput.addEventListener('input', function () {
        const val = hofUserInput.value.trim();
        if (val.length === 0) {
          hofUserSuggestions.style.display = 'none';
          hofUserId.value = '';
          // Clear preview
          document.getElementById('add_preview_name').textContent = 'Name';
          document.getElementById('add_preview_dept').textContent = 'Department';
          document.getElementById('add_preview_avatar').src = '';
          // Reset select
          addUserSelect.selectedIndex = 0;
          return;
        }
        renderHofUserSuggestions(val);
      });

      hofUserSuggestions.addEventListener('mousedown', function (e) {
        const target = e.target.closest('.autocomplete-suggestion');
        if (target && target.dataset.id) {
          hofUserInput.value = target.dataset.name;
          hofUserId.value = target.dataset.id;
          // Update preview
          document.getElementById('add_preview_name').textContent = target.dataset.name;
          document.getElementById('add_preview_dept').textContent = target.dataset.dept;
          document.getElementById('add_preview_avatar').src = target.dataset.photo ? '../uploads/profile/' + target.dataset.photo : '';
          hofUserSuggestions.style.display = 'none';
          // Set select
          for (let i = 0; i < addUserSelect.options.length; i++) {
            if (addUserSelect.options[i].value == target.dataset.id) {
              addUserSelect.selectedIndex = i;
              break;
            }
          }
          // Trigger change event for select to update preview
          addUserSelect.dispatchEvent(new Event('change'));
        }
      });

      hofUserInput.addEventListener('blur', function () {
        setTimeout(() => { hofUserSuggestions.style.display = 'none'; }, 150);
      });

      function updateAddPreview() {
        let userSel = document.getElementById('add_user_id');
        let userOpt = userSel.options[userSel.selectedIndex];
        let name = userOpt ? userOpt.getAttribute('data-name') : '';
        let dept = userOpt ? userOpt.getAttribute('data-dept') : '';
        let photo = userOpt ? userOpt.getAttribute('data-photo') : '';
        let badge = document.getElementById('add_badge_name').value || 'Badge';
        let badgeColor = document.getElementById('add_badge_color').value;
        let bg = document.getElementById('add_bg_gradient').value;
        let border = document.getElementById('add_avatar_border').value;

        document.getElementById('add_preview_name').textContent = name || 'Name';
        document.getElementById('add_preview_dept').textContent = dept || 'Department';
        document.getElementById('add_preview_avatar').src = photo || '';
        document.getElementById('add_preview_badge').innerHTML = `"<i>${badge}</i>"`;
        document.getElementById('add_preview_badge').style.background = badgeColor;
        document.getElementById('add_preview_card').style.background = bg;

        if (border) {
          document.getElementById('add_preview_border').src = border;
          document.getElementById('add_preview_border').style.display = '';
        } else {
          document.getElementById('add_preview_border').style.display = 'none';
        }
      }

      // Add modal event listeners
      document.getElementById('add_user_id').addEventListener('change', updateAddPreview);
      document.getElementById('add_badge_name').addEventListener('input', updateAddPreview);
      document.getElementById('add_badge_color').addEventListener('input', updateAddPreview);
      document.getElementById('add_bg_gradient').addEventListener('input', updateAddPreview);

      document.querySelectorAll('#addHofModal .gradient-box').forEach(function (box) {
        box.addEventListener('click', function () {
          document.getElementById('add_bg_gradient').value = this.getAttribute('data-gradient');
          document.querySelectorAll('#addHofModal .gradient-box').forEach(b => b.classList.remove('selected'));
          this.classList.add('selected');
          updateAddPreview();
        });
      });

      document.querySelectorAll('#addHofModal .avatar-border-thumb').forEach(function (img) {
        img.addEventListener('click', function () {
          document.getElementById('add_avatar_border').value = this.getAttribute('data-border');
          document.querySelectorAll('#addHofModal .avatar-border-thumb').forEach(b => b.classList.remove('selected'));
          this.classList.add('selected');
          updateAddPreview();
        });
      });

      document.getElementById('add_avatar_border').addEventListener('input', updateAddPreview);
      updateAddPreview();

      // --- User Autocomplete for Edit Modal ---
      const editHofUsers = <?php echo json_encode($users); ?>;
      const editHofUserInput = document.getElementById('editHofUserSearchInput');
      const editHofUserId = document.getElementById('editHofUserId');
      const editHofUserSuggestions = document.getElementById('editHofUserSuggestions');

      function renderEditHofUserSuggestions(val) {
        let html = '';
        let filtered = editHofUsers.filter(u =>
          u.name.toLowerCase().includes(val.toLowerCase()) ||
          (u.department && u.department.toLowerCase().includes(val.toLowerCase()))
        );
        filtered.forEach(u => {
          html += `<div class="autocomplete-suggestion" data-id="${u.id}" data-name="${u.name}" data-dept="${u.department || ''}" data-photo="${u.profile_photo || ''}">
          <img src="${u.profile_photo ? '../uploads/profile/' + u.profile_photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(u.name)}" class="autocomplete-avatar">
          <span>${u.name} <small class="text-muted">${u.department || ''}</small></span>
        </div>`;
        });
        editHofUserSuggestions.innerHTML = html || '<div class="autocomplete-suggestion">No user found.</div>';
        editHofUserSuggestions.style.display = html ? 'block' : 'none';
      }

      editHofUserInput.addEventListener('input', function () {
        const val = editHofUserInput.value.trim();
        if (val.length === 0) {
          editHofUserSuggestions.style.display = 'none';
          editHofUserId.value = '';
          document.getElementById('edit_preview_name').textContent = 'Name';
          document.getElementById('edit_preview_dept').textContent = 'Department';
          document.getElementById('edit_preview_avatar').src = '';
          return;
        }
        renderEditHofUserSuggestions(val);
      });

      editHofUserSuggestions.addEventListener('mousedown', function (e) {
        const target = e.target.closest('.autocomplete-suggestion');
        if (target && target.dataset.id) {
          editHofUserInput.value = target.dataset.name;
          editHofUserId.value = target.dataset.id;
          // Update preview
          document.getElementById('edit_preview_name').textContent = target.dataset.name;
          document.getElementById('edit_preview_dept').textContent = target.dataset.dept;
          document.getElementById('edit_preview_avatar').src = target.dataset.photo ? '../uploads/profile/' + target.dataset.photo : '';
          editHofUserSuggestions.style.display = 'none';
          updateEditPreview();
        }
      });

      editHofUserInput.addEventListener('blur', function () {
        setTimeout(() => { editHofUserSuggestions.style.display = 'none'; }, 150);
      });

      function updateEditPreview() {
        let name = editHofUserInput.value || '';
        let user = editHofUsers.find(u => u.name === name);
        let dept = user ? user.department : '';
        let photo = user ? user.profile_photo : '';
        let badge = document.getElementById('edit_badge_name').value || 'Badge';
        let badgeColor = document.getElementById('edit_badge_color').value;
        let bg = document.getElementById('edit_bg_gradient').value;
        let border = document.getElementById('edit_avatar_border').value;

        document.getElementById('edit_preview_name').textContent = name || 'Name';
        document.getElementById('edit_preview_dept').textContent = dept || 'Department';
        document.getElementById('edit_preview_avatar').src = photo ? '../uploads/profile/' + photo : '';
        document.getElementById('edit_preview_badge').innerHTML = `"<i>${badge}</i>"`;
        document.getElementById('edit_preview_badge').style.background = badgeColor;
        document.getElementById('edit_preview_card').style.background = bg;

        if (border) {
          document.getElementById('edit_preview_border').src = border;
          document.getElementById('edit_preview_border').style.display = '';
        } else {
          document.getElementById('edit_preview_border').style.display = 'none';
        }
      }

      document.getElementById('edit_badge_name').addEventListener('input', updateEditPreview);
      document.getElementById('edit_badge_color').addEventListener('input', updateEditPreview);
      document.getElementById('edit_bg_gradient').addEventListener('input', updateEditPreview);
      document.getElementById('edit_avatar_border').addEventListener('input', updateEditPreview);

      document.querySelectorAll('.edit-gradient-box').forEach(function (box) {
        box.addEventListener('click', function () {
          document.getElementById('edit_bg_gradient').value = this.getAttribute('data-gradient');
          document.querySelectorAll('.edit-gradient-box').forEach(b => b.classList.remove('selected'));
          this.classList.add('selected');
          updateEditPreview();
        });
      });

      document.querySelectorAll('.edit-avatar-border-thumb').forEach(function (img) {
        img.addEventListener('click', function () {
          document.getElementById('edit_avatar_border').value = this.getAttribute('data-border');
          document.querySelectorAll('.edit-avatar-border-thumb').forEach(b => b.classList.remove('selected'));
          this.classList.add('selected');
          updateEditPreview();
        });
      });

      // Open Edit Modal on card click
      document.querySelectorAll('.hof-card').forEach(card => {
        card.addEventListener('click', function (event) {
          event.stopPropagation();
          var data = JSON.parse(this.getAttribute('data-hof'));

          // Set modal fields
          document.getElementById('edit_hof_id').value = data.id;
          document.getElementById('edit_badge_name').value = data.badge_name;
          document.getElementById('edit_badge_color').value = data.badge_color;
          document.getElementById('edit_bg_gradient').value = data.card_bg_color;
          document.getElementById('edit_avatar_border').value = data.avatar_border || '';

          // Set user search input and hidden id
          let user = editHofUsers.find(u => u.id == data.user_id);
          if (user) {
            editHofUserInput.value = user.name;
            editHofUserId.value = user.id;
          } else {
            editHofUserInput.value = '';
            editHofUserId.value = '';
          }

          // Highlight gradient
          document.querySelectorAll('.edit-gradient-box').forEach(b => {
            b.classList.remove('selected');
            if (b.getAttribute('data-gradient') == data.card_bg_color) b.classList.add('selected');
          });

          // Highlight border
          document.querySelectorAll('.edit-avatar-border-thumb').forEach(b => {
            b.classList.remove('selected');
            if (b.getAttribute('data-border') == data.avatar_border) b.classList.add('selected');
          });

          updateEditPreview();

          // Hide any open modals before showing edit modal
          document.querySelectorAll('.modal.show').forEach(function (modalEl) {
            bootstrap.Modal.getInstance(modalEl)?.hide();
          });

          var modal = new bootstrap.Modal(document.getElementById('editHofModal'));
          modal.show();
        });
      });

      // Delete button
      document.getElementById('deleteHofBtn').addEventListener('click', function () {
        if (confirm('Are you sure you want to delete this Hall of Fame entry?')) {
          var hof_id = document.getElementById('edit_hof_id').value;
          var form = document.createElement('form');
          form.method = 'POST';
          form.action = '';
          var actionInput = document.createElement('input');
          actionInput.type = 'hidden';
          actionInput.name = 'action';
          actionInput.value = 'delete';
          form.appendChild(actionInput);
          var idInput = document.createElement('input');
          idInput.type = 'hidden';
          idInput.name = 'hof_id';
          idInput.value = hof_id;
          form.appendChild(idInput);
          document.body.appendChild(form);
          form.submit();
        }
      });

      updateEditPreview();

      document.querySelectorAll('.openUploadBorderModal').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var uploadModal = new bootstrap.Modal(document.getElementById('uploadBorderModal'));
          uploadModal.show();
        });
      });

    });
  </script>

</html>