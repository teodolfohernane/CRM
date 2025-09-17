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
if (!has_access('file_manager')) {
  header("Location: forbidden.view.php");
  exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);
function is_admin(): bool
{
  return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Limit for recent files display
$recent_files_limit = 10;

// Fetch only the most recent N files for display
$stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND is_deleted = 0 ORDER BY uploaded_at DESC LIMIT ?");
$stmt->bindValue(1, $user_id, PDO::PARAM_INT);
$stmt->bindValue(2, $recent_files_limit, PDO::PARAM_INT);
$stmt->execute();
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['edit_folder_id'])) {
  $folder_id = intval($_POST['edit_folder_id']);
  $folder_name = trim($_POST['folder_name']);
  $folder_icon = $_POST['folder_icon'] ?? 'fa-folder-open';
  $is_shared = isset($_POST['is_shared']) ? intval($_POST['is_shared']) : 0;
  $shared_with = ($is_shared && isset($_POST['shared_with'])) ? json_encode($_POST['shared_with']) : null;
  if ($folder_name !== '') {
    $stmt = $conn->prepare("UPDATE tbl_folders SET folder_name = ?, folder_icon = ?, is_shared = ?, shared_with = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$folder_name, $folder_icon, $is_shared, $shared_with, $folder_id, $user_id]);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
  }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_folder'])) {
  $folder_name = trim($_POST['folder_name']);
  $folder_icon = $_POST['folder_icon'] ?? 'fa-folder-open';
  $is_shared = isset($_POST['is_shared']) ? intval($_POST['is_shared']) : 0;
  $shared_with = ($is_shared && isset($_POST['shared_with'])) ? json_encode($_POST['shared_with']) : null;
  if ($folder_icon === 'upload' && isset($_FILES['folder_icon_file']) && $_FILES['folder_icon_file']['error'] === UPLOAD_ERR_OK) {
    $icon_name = uniqid() . '_' . basename($_FILES['folder_icon_file']['name']);
    $target_dir = "../../uploads/folder_icons/";
    if (!is_dir($target_dir))
      mkdir($target_dir, 0777, true);
    $target_path = $target_dir . $icon_name;
    move_uploaded_file($_FILES['folder_icon_file']['tmp_name'], $target_path);
    $folder_icon = $icon_name; // Save only the filename
  }
  if ($folder_name !== '') {
    $stmt = $conn->prepare("INSERT INTO tbl_folders (user_id, user_type, folder_name, folder_icon, is_shared, shared_with, is_deleted, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
    $stmt->execute([$user_id, $user_type, $folder_name, $folder_icon, $is_shared, $shared_with]);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_file_id']) && is_admin()) {
  $file_id = intval($_POST['restore_file_id']);
  // Restore file
  $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE id = ?");
  $stmt->execute([$file_id]);
  // Update log
  $stmt = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_by = ?, restored_at = NOW() WHERE file_id = ? AND restored_at IS NULL");
  $stmt->execute([$user_id, $file_id]);
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['permanent_delete_file_id'], $_POST['log_id']) && is_admin()) {
  $file_id = intval($_POST['permanent_delete_file_id']);
  $log_id = intval($_POST['log_id']);
  // Delete file record
  $stmt = $conn->prepare("DELETE FROM tbl_files WHERE id = ?");
  $stmt->execute([$file_id]);
  // Delete log record
  $stmt = $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE id = ?");
  $stmt->execute([$log_id]);
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_folder_id']) && is_admin()) {
  $folder_id = intval($_POST['restore_folder_id']);
  // Restore the folder
  $stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 0 WHERE id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
  // Restore all files in the folder
  $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE folder_id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
  // Update deletion log for each file in the folder
  $stmt = $conn->prepare("SELECT id FROM tbl_files WHERE folder_id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
  $file_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
  foreach ($file_ids as $file_id) {
    $stmtLog = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_by = ?, restored_at = NOW() WHERE file_id = ? AND restored_at IS NULL");
    $stmtLog->execute([$user_id, $file_id]);
  }
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

// Permanently delete folder and its files
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['permanent_delete_folder_id']) && is_admin()) {
  $folder_id = intval($_POST['permanent_delete_folder_id']);
  // Delete all files in the folder
  $stmt = $conn->prepare("DELETE FROM tbl_files WHERE folder_id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
  // Delete the folder
  $stmt = $conn->prepare("DELETE FROM tbl_folders WHERE id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
  // Optionally, delete logs
  $stmt = $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE folder_id = ?");
  $stmt->execute([$folder_id]);
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file_id'])) {
  $file_id = intval($_POST['delete_file_id']);
  $stmt = $conn->prepare("SELECT folder_id FROM tbl_files WHERE id = ? AND user_id = ?");
  $stmt->execute([$file_id, $user_id]);
  $folder_id = $stmt->fetchColumn();

  $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 1, deleted_at = NOW() WHERE id = ? AND user_id = ?");
  $stmt->execute([$file_id, $user_id]);

  $stmt = $conn->prepare("INSERT INTO tbl_file_deletion_log (file_id, folder_id, deleted_by) VALUES (?, ?, ?)");
  $stmt->execute([$file_id, $folder_id, $user_id]);

  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_folder_id'])) {
  $folder_id = intval($_POST['delete_folder_id']);

  // Soft delete the folder
  $stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 1 WHERE id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);

  // Soft delete all files in the folder
  $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 1, deleted_at = NOW() WHERE folder_id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);

  // Log each file deletion
  $stmt = $conn->prepare("SELECT id FROM tbl_files WHERE folder_id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
  $file_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

  foreach ($file_ids as $file_id) {
    $stmtLog = $conn->prepare("INSERT INTO tbl_file_deletion_log (file_id, folder_id, deleted_by) VALUES (?, ?, ?)");
    $stmtLog->execute([$file_id, $folder_id, $user_id]);
  }

  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

$deleted_files = [];
if (is_admin()) {
  $stmt = $conn->prepare("
        SELECT f.*, l.id AS log_id, l.deleted_at
        FROM tbl_file_deletion_log l
        JOIN tbl_files f ON l.file_id = f.id
        WHERE f.is_deleted = 1
          AND l.restored_at IS NULL
          AND l.deleted_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY l.deleted_at DESC
    ");
  $stmt->execute();
  $deleted_files = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$deleted_folders = [];
if (is_admin()) {
  $stmt = $conn->prepare("
    SELECT * FROM tbl_folders
    WHERE user_id = ? AND is_deleted = 1
    ORDER BY id DESC
  ");
  $stmt->execute([$user_id]);
  $deleted_folders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function formatSize($bytes)
{
  if ($bytes >= 1048576)
    return round($bytes / 1048576, 2) . ' MB';
  if ($bytes >= 1024)
    return round($bytes / 1024, 2) . ' KB';
  return $bytes . ' B';
}


$selected_folder_id = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : null;

$folders = [];
$stmt = $conn->prepare("SELECT id, folder_name, folder_icon FROM tbl_folders WHERE user_id = ? AND is_deleted = 0 ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_file'])) {
  $folder_id = !empty($_POST['folder_id']) ? intval($_POST['folder_id']) : null;
  $is_shared = isset($_POST['is_file_shared']) ? 1 : 0;
  $shared_with = ($is_shared && isset($_POST['file_shared_with'])) ? json_encode($_POST['file_shared_with']) : null;

  foreach ($_FILES['user_files']['tmp_name'] as $i => $tmp_name) {
    if ($_FILES['user_files']['error'][$i] === UPLOAD_ERR_OK) {
      $file_name = basename($_FILES['user_files']['name'][$i]);
      $file_type = mime_content_type($tmp_name);
      $file_size = filesize($tmp_name);
      $target_dir = "../../uploads/files/";
      if (!is_dir($target_dir))
        mkdir($target_dir, 0777, true);
      $unique_name = uniqid() . '_' . $file_name;
      $file_path = $target_dir . $unique_name;

      // Security: Validate file extension/type
      $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'mp4', 'avi', 'mov'];
      $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
      if (!in_array($ext, $allowed_ext)) {
        continue; // skip disallowed files
      }

      move_uploaded_file($tmp_name, $file_path);

      $stmt = $conn->prepare("INSERT INTO tbl_files (user_id, user_type, file_name, file_type, file_size, file_path, is_deleted, uploaded_at, folder_id, is_shared, shared_with) VALUES (?, ?, ?, ?, ?, ?, 0, NOW(), ?, ?, ?)");
      $stmt->execute([
        $user_id,
        $user_type,
        $file_name,
        $file_type,
        $file_size,
        "uploads/files/" . $unique_name,
        $folder_id,
        $is_shared,
        $shared_with
      ]);
    }
  }
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}
if (isset($_GET['get_storage_info'])) {
  $selected_folder_id = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : null;
  $stmt = $conn->prepare("SELECT file_size FROM tbl_files WHERE user_id = ? AND is_deleted = 0");
  $stmt->execute([$user_id]);
  $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $total_storage_bytes = 100 * 1024 * 1024 * 1024;
  $used_storage_bytes = 0;
  foreach ($files as $file) {
    $used_storage_bytes += $file['file_size'];
  }
  $used_storage_gb = round($used_storage_bytes / (1024 * 1024 * 1024), 2);
  $max_storage_gb = 100;
  $storage_percent = min(100, round(($used_storage_bytes / $total_storage_bytes) * 100));
  $storage_left = $max_storage_gb - $used_storage_gb;
  echo json_encode([
    'used_storage_gb' => $used_storage_gb,
    'max_storage_gb' => $max_storage_gb,
    'storage_percent' => $storage_percent,
    'storage_left' => $storage_left
  ]);
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}


$stmt = $conn->prepare("SELECT SUM(file_size) FROM tbl_files WHERE user_id = ? AND is_deleted = 0");
$stmt->execute([$user_id]);
$used_storage_bytes = (int) $stmt->fetchColumn();
$total_storage_bytes = 100 * 1024 * 1024 * 1024;
$used_storage_gb = round($used_storage_bytes / (1024 * 1024 * 1024), 2);
$max_storage_gb = 100;
$storage_percent = min(100, round(($used_storage_bytes / $total_storage_bytes) * 100));
$storage_left = $max_storage_gb - $used_storage_gb;
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Storage</title>
  <style>
    .search-bar {
      background: #e9f1fd;
      border-radius: 12px;
      padding: 10px 20px;
      border: none;
      width: 100%;
      margin-bottom: 30px;
    }

    .category-card {

      border-radius: 16px;
      padding: 24px 18px;
      color: #fff;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 16px;
      margin-bottom: 20px;
      min-width: 180px;
    }

    .category-icon {
      font-size: 2rem;
    }

    .category-purple {
      background: #7b6cf6;
    }

    .category-green {
      background: #1ecb98;
    }

    .category-pink {
      background: #f45b84;
    }

    .folder-actions-dropdown {
      opacity: 0;
      transition: opacity 0.2s;
    }

    .folder-actions-dropdown[style*="display: block"] {
      opacity: 1 !important;
    }

    .category-blue {
      background: #3b82f6;
    }

    .category-yellow {
      background: #fbbf24;
      color: #333;
    }

    .file-card {
      border-radius: 12px;
      background: #f5f7fa;
      padding: 18px 14px;
      box-shadow: 0 2px 8px rgba(60, 72, 88, 0.06);
      text-align: center;
      min-width: 120px;
      margin-bottom: 15px;
    }

    .file-card .fa {
      font-size: 1.5rem;
      margin-bottom: 8px;
    }

    .recent-file {
      background: #fff;
      border-radius: 12px;
      padding: 16px 18px;
      display: flex;
      align-items: center;
      margin-bottom: 14px;
      box-shadow: 0 2px 8px rgba(60, 72, 88, 0.06);
    }

    .recent-file .icon {
      font-size: 2rem;
      margin-right: 18px;
    }

    .recent-file .file-info {
      flex: 1;
    }

    .recent-file .file-meta {
      color: #888;
      font-size: 0.95rem;
    }

    .recent-file .fa-share-alt {
      color: #3b82f6;
      cursor: pointer;
      margin-right: 18px;
    }

    .recent-file .fa-ellipsis-h {
      color: #b0b7c3;
      cursor: pointer;
    }

    .recent-file .fa-trash {
      color: #ef4444;
      cursor: pointer;
      margin-right: 18px;
    }

    .sidebar-card {
      background: #fff;
      border-radius: 18px;
      padding: 24px 18px;
      margin-bottom: 22px;
      box-shadow: 0 2px 8px rgba(60, 72, 88, 0.06);
    }

    .storage-bar-bg {
      background: #e9f1fd;
      border-radius: 8px;
      height: 10px;
      width: 100%;
      margin-top: 8px;
      margin-bottom: 8px;
    }

    .storage-bar-fill {
      background: #3b82f6;
      border-radius: 8px;
      height: 10px;
    }

    .shared-folder {
      border-radius: 8px;
      padding: 10px 14px;
      margin-bottom: 10px;
      color: #fff;
      font-weight: 500;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }



    .shared-blue {
      background: #b5e4ff;
      color: #1e293b;
    }

    .shared-green {
      background: #d1fae5;
      color: #065f46;
    }

    .shared-pink {
      background: #fbcfe8;
      color: #831843;
    }

    .add-more-btn {
      background: #e9f1fd;
      color: #3b82f6;
      border: none;
      border-radius: 8px;
      width: 100%;
      padding: 10px 0;
      font-weight: 500;
      margin-top: 8px;
    }

    /* Recycle Bin Modal */
    #recycleBinModal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      background: rgba(0, 0, 0, 0.3);
      z-index: 9999;
      align-items: center;
      justify-content: center;
    }

    #recycleBinModal .modal-content {
      background: #fff;
      border-radius: 12px;
      padding: 32px;
      width: 400px;
      max-width: 90vw;
    }

    @media (max-width: 991.98px) {
      .sidebar-col {
        margin-top: 30px;
      }
    }
  </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
  </body>
  <?php include 'includes/header_includes.php'; ?>
  <?php include 'includes/sidenav.php'; ?>
  <?php include 'includes/note_notification.php'; ?>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid py-4">
      <div class="row mb-4">
        <div class="hero">
          <h2>Manage Files</h2>
          <p class="mb-0">Manage all your files and storage.</p>
        </div>
      </div>

      <div class="row">
        <!-- Main Content -->
        <div class="col-lg-9">
          <div class="mb-4">
            <div class="d-flex flex-wrap gap-3">
              <?php foreach ($folders as $folder): ?>
                <div class="position-relative" style="display:inline-block;">
                  <a href="folder.view.php?folder_id=<?= $folder['id'] ?>" style="text-decoration:none;">
                    <?php
                    $is_image_icon = isset($folder['folder_icon']) && !str_starts_with($folder['folder_icon'], 'fa-');
                    ?>
                    <div class="file-card<?= ($selected_folder_id == $folder['id']) ? ' selected' : '' ?>">
                      <?php if ($is_image_icon): ?>
                        <img src="../../uploads/folder_icons/<?= htmlspecialchars($folder['folder_icon']) ?>"
                          alt="Folder Icon" style="width:32px;height:32px;border-radius:6px;">
                      <?php else: ?>
                        <i class="fa <?= htmlspecialchars($folder['folder_icon'] ?? 'fa-folder-open') ?> text-primary"></i>
                      <?php endif; ?>
                      <div><?= htmlspecialchars($folder['folder_name']) ?></div>
                      <?php
                      $stmt = $conn->prepare("SELECT COUNT(*) FROM tbl_files WHERE user_id = ? AND folder_id = ? AND is_deleted = 0");
                      $stmt->execute([$user_id, $folder['id']]);
                      $file_count = $stmt->fetchColumn();
                      ?>
                      <small class="text-muted"><?= $file_count ?> files</small>
                    </div>
                  </a>
                  <!-- More (ellipsis) icon for folder actions -->
                  <i class="fa fa-ellipsis-h folder-more-btn"
                    style="cursor:pointer; position:absolute; top:10px; right:10px; z-index:2;" title="More"
                    data-folder-id="<?= $folder['id'] ?>"></i>
                  <!-- Dropdown menu for folder actions -->
                  <div class="folder-actions-dropdown" id="folder-actions-<?= $folder['id'] ?>"
                    style="display:none; position:absolute; top:35px; right:10px; background:#fff; border:1px solid #ddd; border-radius:6px; box-shadow:0 2px 8px rgba(0,0,0,0.08); min-width:120px; z-index:10;">
                    <button class="dropdown-item w-100 text-start px-3 py-2 border-0 bg-white"
                      onclick="editFolder(<?= $folder['id'] ?>, '<?= htmlspecialchars(addslashes($folder['folder_name'])) ?>', '<?= htmlspecialchars(addslashes($folder['folder_icon'])) ?>')">
                      <i class="fa fa-edit me-2"></i>Edit
                    </button>
                    <form method="POST" onsubmit="return confirm('Delete this folder and all its files?');">
                      <input type="hidden" name="delete_folder_id" value="<?= $folder['id'] ?>">
                      <button type="submit"
                        class="dropdown-item w-100 text-start px-3 py-2 border-0 bg-white text-danger">
                        <i class="fa fa-trash me-2"></i>Delete
                      </button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>
              <!-- Add Folder Button -->
              <div class="file-card d-flex align-items-center justify-content-center"
                style="background:#e9f1fd;color:#3b82f6;cursor:pointer;" data-bs-toggle="modal"
                data-bs-target="#addFolderModal">
                <i class="fa fa-plus"></i>
              </div>
            </div>
          </div>

          <!-- Files in selected folder -->
          <div class="mb-4">
            <h5 class="mb-3 fw-bold">
              <?= $selected_folder_id ? 'Recent Files' : 'Recent Files' ?>
            </h5>
            <?php if (empty($files)): ?>
              <div class="text-muted">No files found.</div>
            <?php else: ?>
              <?php foreach ($files as $file): ?>
                <div class="recent-file">
                  <span class="icon">
                    <?php
                    $icon = 'fa-file';
                    $ext = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif']))
                      $icon = 'fa-image text-primary';
                    elseif (in_array($ext, ['pdf']))
                      $icon = 'fa-file-pdf text-danger';
                    elseif (in_array($ext, ['mp4', 'avi', 'mov']))
                      $icon = 'fa-video text-pink';
                    elseif (in_array($ext, ['mp3', 'wav']))
                      $icon = 'fa-microphone text-info';
                    elseif (in_array($ext, ['doc', 'docx']))
                      $icon = 'fa-file-word text-primary';
                    elseif (in_array($ext, ['xls', 'xlsx', 'csv']))
                      $icon = 'fa-file-excel text-success';
                    elseif (in_array($ext, ['ppt', 'pptx']))
                      $icon = 'fa-file-powerpoint text-warning';
                    elseif (in_array($ext, ['txt']))
                      $icon = 'fa-file-alt text-secondary';
                    ?>
                    <i class="fa <?= $icon ?>"></i>
                  </span>
                  <div class="file-info">
                    <div class="fw-bold"><?= htmlspecialchars($file['file_name']) ?></div>
                    <div class="file-meta"><?= strtoupper($file['file_type']) ?> file &nbsp; • &nbsp;
                      <?= formatSize($file['file_size']) ?>
                    </div>
                  </div>
                  <a href="process/process_download_files.php?file=<?= urlencode(basename($file['file_path'])) ?>">
                    <i class="fa fa-download me-3" style="color:#3b82f6; cursor:pointer;" title="Retrieve/Download"></i>
                  </a>
                  <!-- <i class="fa fa-share-alt me-3" style="cursor:pointer;" title="Share"></i> -->
                  <i class="fa fa-trash me-3 file-delete-btn" style="color:#ef4444; cursor:pointer;"
                    title="Delete this file" onclick="confirmDeleteFile(<?= $file['id'] ?>)">
                  </i>
                  <i class="fa fa-ellipsis-h" style="cursor:pointer;" title="More"></i>
                </div>
              <?php endforeach; ?>
              <?php if (count($files) >= $recent_files_limit): ?>
                <div class="text-center mt-2">
                  <a href="all_files.view.php" class="btn btn-link">View all files</a>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
        <!-- Sidebar -->
        <div class="col-lg-3 sidebar-col">
          <!-- Add new files -->
          <div class="sidebar-card text-center mb-4" style="cursor:pointer;" data-bs-toggle="modal"
            data-bs-target="#addFilesModal">
            <i class="fa fa-file-upload fa-3x mb-3 text-primary"></i>
            <div class="fw-bold mb-2">Add new files</div>
          </div>
          <!-- Storage -->
          <div class="sidebar-card mb-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="fw-bold">Your Storage</span>
              <span class="text-primary fw-bold" id="storageLeft"><?= 100 - $storage_percent ?>% left</span>
            </div>
            <div class="storage-bar-bg">
              <div class="storage-bar-fill" id="storageBarFill" style="width: <?= $storage_percent ?>%;"></div>
            </div>
            <div class="text-muted small" id="storageText">
              <?= $used_storage_gb ?> GB are used out of <?= $max_storage_gb ?> GB
            </div>
          </div>
          <!-- Shared Folders -->
          <div class="sidebar-card">
            <div class="fw-bold mb-2">Your Shared Folders</div>
            <?php
            // Fetch shared folders for this user (folders where is_shared=1 and shared_with is not null/empty)
            $sharedFolders = $conn->prepare("SELECT id, folder_name, shared_with FROM tbl_folders WHERE user_id = ? AND is_deleted = 0 AND is_shared = 1 AND shared_with IS NOT NULL AND shared_with != ''");
            $sharedFolders->execute([$user_id]);
            foreach ($sharedFolders->fetchAll(PDO::FETCH_ASSOC) as $folder):
              $shared_with_ids = json_decode($folder['shared_with'], true) ?: [];
              ?>
              <a href="folder.view.php?folder_id=<?= $folder['id'] ?>" style="text-decoration:none;">
                <div class="shared-folder shared-blue mb-2">
                  <?= htmlspecialchars($folder['folder_name']) ?>
                  <span style="display: flex; align-items: center; gap: 3px;">
                    <?php
                    if (!empty($shared_with_ids)) {
                      $displayed = 0;
                      foreach ($shared_with_ids as $uid) {
                        if ($displayed >= 3)
                          break;
                        $userStmt = $conn->prepare("SELECT name, profile_photo FROM tbluser WHERE id = ?");
                        $userStmt->execute([$uid]);
                        $user = $userStmt->fetch(PDO::FETCH_ASSOC);
                        $avatar = (!empty($user['profile_photo']) && file_exists('../../uploads/profile/' . $user['profile_photo']))
                          ? '../../uploads/profile/' . $user['profile_photo']
                          : '../../media/asset-corp.png';
                        ?>
                        <img src="<?= htmlspecialchars($avatar) ?>" alt="<?= htmlspecialchars($user['name'] ?? 'User') ?>"
                          title="<?= htmlspecialchars($user['name'] ?? 'User') ?>"
                          style="width:24px;height:24px;border-radius:50%;object-fit:cover;border:2px solid #fff;">
                        <?php
                        $displayed++;
                      }
                      if (count($shared_with_ids) > 3) {
                        echo '<span style="margin-left:4px;font-size:12px;color:#555;">+' . (count($shared_with_ids) - 3) . '</span>';
                      }
                    }
                    ?>
                  </span>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
          <!-- Recycle Bin -->
          <a href="retrieval.view.php" style="text-decoration:none;">
            <div class="sidebar-card text-center mb-4" style="cursor:pointer;">
              <i class="fa fa-trash fa-2x mb-2 text-danger"></i>
              <div class="fw-bold mb-2">Recycle Bin</div>
              <small class="text-muted">View & restore deleted files</small>
            </div>
          </a>
        </div>
        <footer class="footer pt-3 mt-4">
          <div class="container-fluid">
            <div class="row align-items-center justify-content-lg-between">
              <div class="col-lg-6 mb-lg-0 mb-4">
                <div class="copyright text-center text-sm text-muted text-lg-start">
                  ©
                  <script>
                    document.write(new Date().getFullYear())
                  </script>
                  Storage
                </div>
              </div>
            </div>
          </div>
        </footer>
      </div>
  </main>

  <div class="modal fade" id="addFolderModal" tabindex="-1" aria-labelledby="addFolderModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="addEditFolderForm" method="POST" enctype="multipart/form-data">
          <div class="modal-header">
            <h5 class="modal-title" id="addFolderModalLabel">Add New Folder</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="edit_folder_id" id="edit_folder_id">
            <input type="text" class="form-control mb-3" name="folder_name" id="folder_name" placeholder="Folder Name"
              required>
            <select class="form-control mb-3" name="folder_icon" id="folder_icon" required
              style="max-height:180px; overflow-y:auto;">
              <option value="fa-folder-open" selected>Default Folder</option>
              <option value="fa-book">Book</option>
              <option value="fa-image">Image</option>
              <option value="fa-music">Music</option>
              <option value="fa-video">Video</option>
              <option value="fa-file-pdf">PDF</option>
              <option value="fa-briefcase">Briefcase</option>
              <option value="fa-file-word">Word Document</option>
              <option value="fa-file-excel">Excel Spreadsheet</option>
              <option value="fa-file-powerpoint">PowerPoint Presentation</option>
              <option value="fa-file-alt">Text File</option>
              <option value="fa-project-diagram">Project Management</option>
              <option value="fa-folder">Folder</option>
              <option value="fa-folder-plus">Folder Plus</option>
              <option value="fa-folder-minus">Folder Minus</option>
              <option value="fa-folder-open-text">Folder Open Text</option>
              <option value="upload">Upload Image/Icon</option>
            </select>
            <input type="file" class="form-control mb-3" name="folder_icon_file" id="folder_icon_file" accept="image/*"
              style="display:none;">
            <input type="text" class="form-control mb-3" name="custom_folder_icon" id="custom_folder_icon"
              placeholder="Enter FontAwesome icon class (e.g. fa-project-diagram)" style="display:none;">
            <select class="form-control mb-3" name="is_shared" id="folder_is_shared" required>
              <option value="0" selected>Private</option>
              <option value="1">Share with specific users</option>
            </select>
            <div id="folderSharedUsersDiv" style="display:none;">
              <label>Select users to share with:</label>
              <select class="form-control mb-3" name="shared_with[]" id="folder_shared_with" multiple>
                <?php
                $users = $conn->query("SELECT id, name FROM tbluser WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($users as $user) {
                  echo '<option value="' . $user['id'] . '">' . htmlspecialchars($user['name']) . '</option>';
                }
                ?>
              </select>
            </div>
            <input type="hidden" name="add_folder" id="add_folder_flag" value="1">
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary" id="addEditFolderBtn">Create</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>



  <div class="modal fade" id="addFilesModal" tabindex="-1" aria-labelledby="addFilesModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="uploadForm" enctype="multipart/form-data" method="POST">
          <div class="modal-header">
            <h5 class="modal-title" id="addFilesModalLabel">Add New Files</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <label for="upload_folder_id" class="mb-1">Select Folder (optional):</label>
            <select class="form-control mb-3" name="folder_id" id="upload_folder_id">
              <option value="">No Folder (Private)</option>
              <?php foreach ($folders as $folder): ?>
                <option value="<?= $folder['id'] ?>">
                  <?= htmlspecialchars($folder['folder_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input type="file" class="form-control mb-3" name="user_files[]" multiple required
              accept=".pdf,.jpg,.jpeg,.png,.gif,.mp4,.avi,.mov">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" id="is_file_shared" name="is_file_shared" value="1">
              <label class="form-check-label" for="is_file_shared">Share your files with other user</label>
            </div>
            <div id="fileSharedUsersDiv" style="display:none;">
              <label>Select users to share with:</label>
              <select class="form-control mb-3" name="file_shared_with[]" id="file_shared_with" multiple>
                <?php
                $users = $conn->query("SELECT id, name FROM tbluser WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($users as $user) {
                  echo '<option value="' . $user['id'] . '">' . htmlspecialchars($user['name']) . '</option>';
                }
                ?>
              </select>
              <input type="hidden" name="add_file" value="1">

            </div>
            <div class="progress mb-2" style="height: 20px; display:none;" id="uploadProgressBarContainer">
              <div class="progress-bar" id="uploadProgressBar" role="progressbar" style="width: 0%">0%</div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-primary">Upload</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="deleteFileModal" tabindex="-1" aria-labelledby="deleteFileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0">
        <form id="deleteFileForm" method="POST">
          <div class="modal-header border-0 pb-0">
            <h5 class="modal-title text-danger" id="deleteFileModalLabel">
              <i class="fa fa-trash me-2"></i> Confirm Delete
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body text-center">
            <i class="fa fa-exclamation-triangle fa-3x text-warning mb-3"></i>
            <div class="fw-bold mb-2">Are you sure you want to move this file to the recycle bin?</div>
            <div class="text-muted mb-3">You can restore it from the recycle bin within 30 days.</div>
            <input type="hidden" name="delete_file_id" id="delete_file_id">
          </div>
          <div class="modal-footer border-0 pt-0 justify-content-center">
            <button type="submit" class="btn btn-danger px-4">
              <i class="fa fa-trash me-2"></i>Yes, Move to Recycle Bin
            </button>
            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>



  </body>
  <?php include 'components/toast/toast.php'; ?>
  <script src="assets/js/TOAST.js"></script>
  <script>
    document.getElementById('folder_is_shared').addEventListener('change', function () {
      document.getElementById('folderSharedUsersDiv').style.display = this.value == '1' ? 'block' : 'none';
    });

    document.getElementById('is_file_shared').addEventListener('change', function () {
      document.getElementById('fileSharedUsersDiv').style.display = this.checked ? 'block' : 'none';
    });
    document.getElementById('folder_icon').addEventListener('change', function () {
      document.getElementById('folder_icon_file').style.display = this.value === 'upload' ? 'block' : 'none';
    });
    document.querySelectorAll('.folder-more-btn').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        document.querySelectorAll('.folder-actions-dropdown').forEach(function (dd) {
          dd.style.display = 'none';
        });

        var folderId = btn.getAttribute('data-folder-id');
        var dropdown = document.getElementById('folder-actions-' + folderId);
        if (dropdown) dropdown.style.display = 'block';
      });
    });

    document.addEventListener('click', function () {
      document.querySelectorAll('.folder-actions-dropdown').forEach(function (dd) {
        dd.style.display = 'none';
      });
    });


    function editFolder(folderId, folderName, folderIcon) {
      document.getElementById('edit_folder_id').value = folderId;
      document.getElementById('folder_name').value = folderName;
      document.getElementById('folder_icon').value = folderIcon;
      document.getElementById('add_folder_flag').removeAttribute('name');
      document.getElementById('addEditFolderBtn').textContent = 'Save Changes';
      document.getElementById('addFolderModalLabel').textContent = 'Edit Folder';
      var modal = new bootstrap.Modal(document.getElementById('addFolderModal'));
      modal.show();
    }

    // Reset modal for adding
    document.querySelector('[data-bs-target="#addFolderModal"]').addEventListener('click', function () {
      document.getElementById('edit_folder_id').value = '';
      document.getElementById('folder_name').value = '';
      document.getElementById('folder_icon').value = 'fa-folder-open';
      document.getElementById('add_folder_flag').setAttribute('name', 'add_folder');
      document.getElementById('addEditFolderBtn').textContent = 'Create';
      document.getElementById('addFolderModalLabel').textContent = 'Add New Folder';
    });


    document.getElementById('recycleBinBtn').onclick = function () {
      document.getElementById('recycleBinModal').style.display = 'flex';
    };
    document.getElementById('recycleBinModal').onclick = function (e) {
      if (e.target === this) this.style.display = 'none';
    };

    document.getElementById('folder_is_shared').addEventListener('change', function () {
      document.getElementById('folderSharedUsersDiv').style.display = this.value == '1' ? 'block' : 'none';
    });

    document.getElementById('is_file_shared').addEventListener('change', function () {
      document.getElementById('fileSharedUsersDiv').style.display = this.checked ? 'block' : 'none';
    });

    function confirmDeleteFile(fileId) {
      if (confirm('Are you sure you want to move this file to the recycle bin?\nYou can restore it from the recycle bin within 30 days.')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_file_id';
        input.value = fileId;
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
      }

    }

    document.getElementById('uploadForm').onsubmit = function (e) {
      e.preventDefault();
      var form = this;
      var formData = new FormData(form);
      var progressBar = document.getElementById('uploadProgressBar');
      var progressBarContainer = document.getElementById('uploadProgressBarContainer');
      progressBarContainer.style.display = 'block';
      progressBar.style.width = '0%';
      progressBar.textContent = '0%';

      var xhr = new XMLHttpRequest();
      xhr.upload.onprogress = function (e) {
        if (e.lengthComputable) {
          var percent = Math.round((e.loaded / e.total) * 100);
          progressBar.style.width = percent + '%';
          progressBar.textContent = percent + '%';
        }
      };
      xhr.onload = function () {
        if (xhr.status == 200) {
          let resp;
          try {
            resp = JSON.parse(xhr.responseText);
          } catch (e) {
            progressBar.style.width = '100%';
            progressBar.textContent = 'Server error!';
            return;
          }
          if (resp.success) {
            progressBar.style.width = '100%';
            progressBar.textContent = 'Upload complete!';
            // Hide modal
            var modalEl = document.getElementById('addFilesModal');
            if (modalEl) {
              var modal = bootstrap.Modal.getInstance(modalEl);
              if (modal) modal.hide();
            }
            // Optionally update storage info
            fetch('?get_storage_info=1')
              .then(response => response.json())
              .then(data => {
                document.getElementById('storageLeft').textContent = data.storage_left + '% left';
                document.getElementById('storageBarFill').style.width = data.storage_percent + '%';
                document.getElementById('storageText').textContent = data.used_storage_gb + ' GB are used out of ' + data.max_storage_gb + ' GB';
              });
            // DO NOT reload page, just reset form and hide progress
            form.reset();
            progressBarContainer.style.display = 'none';
            // Optionally show a toast or notification here
          } else {
            progressBar.style.width = '100%';
            progressBar.textContent = 'Error!';
          }
        } else {
          progressBar.style.width = '100%';
          progressBar.textContent = 'Error!';
        }
      };
      xhr.open('POST', '');
      xhr.send(formData);
    };
  </script>

</html>