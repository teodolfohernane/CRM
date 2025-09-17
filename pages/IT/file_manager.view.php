<?php
require_once __DIR__ . '/../../config/db_connect.php';
if (session_status() === PHP_SESSION_NONE) { @session_start(); }

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
  header("Location: ../sign-in.php");
  exit();
}

$user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'];
$user_type = $_SESSION['user_type'] ?? 'admin';

function is_admin(): bool
{
  return isset($_SESSION['user_type']);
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
    $target_dir = __DIR__ . '/../../uploads/folder_icons/';
    if (!is_dir($target_dir))
      mkdir($target_dir, 0777, true);
    $target_path = $target_dir . $icon_name;
    move_uploaded_file($_FILES['folder_icon_file']['tmp_name'], $target_path);
    $folder_icon = $icon_name;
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
  $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE id = ?");
  $stmt->execute([$file_id]);
  $stmt = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_by = ?, restored_at = NOW() WHERE file_id = ? AND restored_at IS NULL");
  $stmt->execute([$user_id, $file_id]);
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['permanent_delete_file_id'], $_POST['log_id']) && is_admin()) {
  $file_id = intval($_POST['permanent_delete_file_id']);
  $log_id = intval($_POST['log_id']);
  $stmt = $conn->prepare("DELETE FROM tbl_files WHERE id = ?");
  $stmt->execute([$file_id]);
  $stmt = $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE id = ?");
  $stmt->execute([$log_id]);
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_folder_id']) && is_admin()) {
  $folder_id = intval($_POST['restore_folder_id']);
  $stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 0 WHERE id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
  $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE folder_id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['permanent_delete_folder_id']) && is_admin()) {
  $folder_id = intval($_POST['permanent_delete_folder_id']);
  $stmt = $conn->prepare("DELETE FROM tbl_files WHERE folder_id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
  $stmt = $conn->prepare("DELETE FROM tbl_folders WHERE id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);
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

  $stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 1 WHERE id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);

  $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 1, deleted_at = NOW() WHERE folder_id = ? AND user_id = ?");
  $stmt->execute([$folder_id, $user_id]);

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
      $target_dir = __DIR__ . '/../../uploads/files/';
      if (!is_dir($target_dir))
        mkdir($target_dir, 0777, true);
      $unique_name = uniqid() . '_' . $file_name;
      $file_path = $target_dir . $unique_name;

      $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'mp4', 'avi', 'mov'];
      $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
      if (!in_array($ext, $allowed_ext)) {
        continue;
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
<html lang="en" class="h-full bg-slate-50">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>File Manager - IT Department</title>
  <script src="https://cdn.tailwindcss.com"></script>
  
  <!-- Dynamic Theme CSS -->
  <?php include 'includes/theme_helper.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Fix layout to prevent content moving when zooming */
    .main-container {
      display: flex;
      min-height: 100vh;
      max-width: 100vw;
      overflow-x: hidden;
    }

    .sidebar-container {
      flex-shrink: 0;
      width: 16rem; /* 64 * 0.25rem = 16rem for w-64 */
      height: 100vh;
      overflow-y: auto;
      scrollbar-width: none; /* Firefox */
      -ms-overflow-style: none; /* IE and Edge */
    }

    .sidebar-container::-webkit-scrollbar {
      display: none; /* Chrome, Safari, Opera */
    }

    .content-container {
      flex: 1;
      min-width: 0; /* Important: allows flex item to shrink below content size */
      display: flex;
      flex-direction: column;
      height: 100vh;
    }

    .content-main {
      flex: 1;
      overflow-y: auto;
      padding: 0;
      margin: 0;
      height: calc(100vh - 60px); /* Subtract topbar height */
      scrollbar-width: none; /* Firefox */
      -ms-overflow-style: none; /* IE and Edge */
    }

    .content-main::-webkit-scrollbar {
      display: none; /* Chrome, Safari, Opera */
    }

    /* Ensure content doesn't exceed viewport */
    .content-wrapper {
      max-width: calc(100vw - 16rem);
      width: 100%;
    }

    @media (max-width: 768px) {
      .sidebar-container {
        width: 0;
        overflow: hidden;
      }
      
      .content-wrapper {
        max-width: 100vw;
      }
      
      .content-main {
        height: calc(100vh - 60px);
      }
    }
    .file-card {
      border-radius: 12px;
      background: #f5f7fa;
      padding: 18px 14px;
      box-shadow: 0 2px 8px rgba(60, 72, 88, 0.06);
      text-align: center;
      min-width: 120px;
      margin-bottom: 15px;
      transition: all 0.3s ease;
    }

    .file-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(60, 72, 88, 0.12);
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
      transition: all 0.3s ease;
    }

    .recent-file:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(60, 72, 88, 0.12);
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

    .sidebar-card {
      background: #fff;
      border-radius: 18px;
      padding: 24px 18px;
      margin-bottom: 22px;
      box-shadow: 0 2px 8px rgba(60, 72, 88, 0.06);
      transition: all 0.3s ease;
    }

    .sidebar-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(60, 72, 88, 0.12);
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
      background: #10b981;
      border-radius: 8px;
      height: 10px;
      transition: width 0.3s ease;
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
      transition: all 0.3s ease;
    }

    .shared-folder:hover {
      transform: translateX(4px);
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

    .folder-actions-dropdown {
      opacity: 0;
      transition: opacity 0.2s;
    }

    .folder-actions-dropdown[style*="display: block"] {
      opacity: 1 !important;
    }

    .emerald-gradient {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }

    .emerald-light-gradient {
      background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    }
  </style>
</head>

<body class="h-full">
  <div class="main-container">
    <div class="sidebar-container">
      <?php include 'includes/sidebar.php'; ?>
    </div>
    
    <div class="content-container">
      <div class="flex-shrink-0">
        <?php include 'includes/topbar.php'; ?>
      </div>
      
      <main class="content-main bg-slate-50">
        <div class="content-wrapper">
          <div class="px-4 py-6">
          <!-- Hero Banner -->
          <div class="mb-6">
            <?php
            $hero_title = 'File Manager';
            $hero_subtitle = 'Manage all your files and storage';
            $hero_actions_html = '<button onclick="document.getElementById(\'addFolderModal\').classList.remove(\'hidden\')" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white/20 text-white border border-white/30 hover:bg-white/30 transition">
                <span>📁</span>
                <span>Add Folder</span>
            </button>';
            $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png';
            include __DIR__ . '/includes/hero_banner.php';
            ?>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- Main Content -->
            <div class="lg:col-span-3">
              <!-- Folders Grid -->
              <div class="mb-6">
                <h2 class="text-lg font-semibold text-slate-800 mb-4">Folders</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                  <?php foreach ($folders as $folder): ?>
                    <div class="position-relative">
                      <a href="folder.view.php?folder_id=<?= $folder['id'] ?>" class="block">
                        <?php
                        $is_image_icon = isset($folder['folder_icon']) && !str_starts_with($folder['folder_icon'], 'fa-');
                        ?>
                        <div class="file-card<?= ($selected_folder_id == $folder['id']) ? ' ring-2 ring-emerald-500' : '' ?>">
                          <?php if ($is_image_icon): ?>
                            <img src="/projectasset/uploads/folder_icons/<?= htmlspecialchars($folder['folder_icon']) ?>"
                              alt="Folder Icon" class="w-8 h-8 mx-auto rounded">
                          <?php else: ?>
                            <i class="fa <?= htmlspecialchars($folder['folder_icon'] ?? 'fa-folder-open') ?> text-emerald-600"></i>
                          <?php endif; ?>
                          <div class="font-medium text-slate-800 mt-2"><?= htmlspecialchars($folder['folder_name']) ?></div>
                          <?php
                          $stmt = $conn->prepare("SELECT COUNT(*) FROM tbl_files WHERE user_id = ? AND folder_id = ? AND is_deleted = 0");
                          $stmt->execute([$user_id, $folder['id']]);
                          $file_count = $stmt->fetchColumn();
                          ?>
                          <small class="text-slate-500"><?= $file_count ?> files</small>
                        </div>
                      </a>
                      <i class="fa fa-ellipsis-h folder-more-btn position-absolute"
                        style="cursor:pointer; top:10px; right:10px; z-index:2;" 
                        data-folder-id="<?= $folder['id'] ?>"></i>
                      <div class="folder-actions-dropdown position-absolute" id="folder-actions-<?= $folder['id'] ?>"
                        style="display:none; top:35px; right:10px; background:#fff; border:1px solid #ddd; border-radius:6px; box-shadow:0 2px 8px rgba(0,0,0,0.08); min-width:120px; z-index:10;">
                        <button class="dropdown-item w-100 text-start px-3 py-2 border-0 bg-white"
                          onclick="editFolder(<?= $folder['id'] ?>, '<?= htmlspecialchars(addslashes($folder['folder_name'])) ?>', '<?= htmlspecialchars(addslashes($folder['folder_icon'])) ?>')">
                          <i class="fa fa-edit me-2"></i>Edit
                        </button>
                        <form method="POST" onsubmit="return confirm('Delete this folder and all its files?');">
                          <input type="hidden" name="delete_folder_id" value="<?= $folder['id'] ?>">
                          <button type="submit" class="dropdown-item w-100 text-start px-3 py-2 border-0 bg-white text-danger">
                            <i class="fa fa-trash me-2"></i>Delete
                          </button>
                        </form>
                      </div>
                    </div>
                  <?php endforeach; ?>
                  
                  <!-- Add Folder Button -->
                  <div class="file-card emerald-light-gradient cursor-pointer flex items-center justify-center" 
                       data-bs-toggle="modal" data-bs-target="#addFolderModal">
                    <i class="fa fa-plus text-emerald-600 text-xl"></i>
                  </div>
                </div>
              </div>

              <!-- Recent Files -->
              <div class="mb-6">
                <h2 class="text-lg font-semibold text-slate-800 mb-4">Recent Files</h2>
                <?php if (empty($files)): ?>
                  <div class="text-center py-8 text-slate-500">
                    <i class="fa fa-file-o text-4xl mb-4"></i>
                    <p>No files found</p>
                  </div>
                <?php else: ?>
                  <div class="space-y-3">
                    <?php foreach ($files as $file): ?>
                      <div class="recent-file">
                        <span class="icon">
                          <?php
                          $icon = 'fa-file';
                          $ext = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
                          if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif']))
                            $icon = 'fa-image text-blue-500';
                          elseif (in_array($ext, ['pdf']))
                            $icon = 'fa-file-pdf text-red-500';
                          elseif (in_array($ext, ['mp4', 'avi', 'mov']))
                            $icon = 'fa-video text-pink-500';
                          elseif (in_array($ext, ['mp3', 'wav']))
                            $icon = 'fa-microphone text-cyan-500';
                          elseif (in_array($ext, ['doc', 'docx']))
                            $icon = 'fa-file-word text-blue-600';
                          elseif (in_array($ext, ['xls', 'xlsx', 'csv']))
                            $icon = 'fa-file-excel text-green-600';
                          elseif (in_array($ext, ['ppt', 'pptx']))
                            $icon = 'fa-file-powerpoint text-orange-500';
                          elseif (in_array($ext, ['txt']))
                            $icon = 'fa-file-alt text-slate-500';
                          ?>
                          <i class="fa <?= $icon ?>"></i>
                        </span>
                        <div class="file-info">
                          <div class="font-semibold text-slate-800"><?= htmlspecialchars($file['file_name']) ?></div>
                          <div class="file-meta"><?= strtoupper($file['file_type']) ?> file • <?= formatSize($file['file_size']) ?></div>
                        </div>
                        <div class="flex items-center gap-3">
                          <a href="process/process_download_files.php?file=<?= urlencode(basename($file['file_path'])) ?>">
                            <i class="fa fa-download text-emerald-600 hover:text-emerald-700 cursor-pointer" title="Download"></i>
                          </a>
                          <i class="fa fa-trash text-red-500 hover:text-red-600 cursor-pointer" 
                             title="Delete" onclick="confirmDeleteFile(<?= $file['id'] ?>)"></i>
                          <i class="fa fa-ellipsis-h text-slate-400 hover:text-slate-600 cursor-pointer" title="More"></i>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <?php if (count($files) >= $recent_files_limit): ?>
                    <div class="text-center mt-4">
                      <a href="all_files.view.php" class="text-emerald-600 hover:text-emerald-700 font-medium">View all files</a>
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
              <!-- Add Files Card -->
              <div class="sidebar-card text-center cursor-pointer emerald-gradient text-white" 
                   data-bs-toggle="modal" data-bs-target="#addFilesModal">
                <i class="fa fa-file-upload text-3xl mb-3"></i>
                <div class="font-semibold mb-2">Add New Files</div>
                <small>Upload files to your storage</small>
              </div>

              <!-- Storage Card -->
              <div class="sidebar-card">
                <div class="flex justify-between items-center mb-2">
                  <span class="font-semibold text-slate-800">Storage</span>
                  <span class="text-emerald-600 font-semibold" id="storageLeft"><?= 100 - $storage_percent ?>% left</span>
                </div>
                <div class="storage-bar-bg">
                  <div class="storage-bar-fill" id="storageBarFill" style="width: <?= $storage_percent ?>%;"></div>
                </div>
                <div class="text-slate-500 text-sm" id="storageText">
                  <?= $used_storage_gb ?> GB of <?= $max_storage_gb ?> GB used
                </div>
              </div>

              <!-- Shared Folders -->
              <div class="sidebar-card">
                <div class="font-semibold text-slate-800 mb-3">Shared Folders</div>
                <?php
                $sharedFolders = $conn->prepare("SELECT id, folder_name, shared_with FROM tbl_folders WHERE user_id = ? AND is_deleted = 0 AND is_shared = 1 AND shared_with IS NOT NULL AND shared_with != ''");
                $sharedFolders->execute([$user_id]);
                foreach ($sharedFolders->fetchAll(PDO::FETCH_ASSOC) as $folder):
                  $shared_with_ids = json_decode($folder['shared_with'], true) ?: [];
                  ?>
                  <a href="folder.view.php?folder_id=<?= $folder['id'] ?>" class="block no-underline">
                    <div class="shared-folder shared-green mb-2">
                      <?= htmlspecialchars($folder['folder_name']) ?>
                      <span class="flex items-center gap-1">
                        <?php
                        if (!empty($shared_with_ids)) {
                          $displayed = 0;
                          foreach ($shared_with_ids as $uid) {
                            if ($displayed >= 3) break;
                            $userStmt = $conn->prepare("SELECT name, profile_photo FROM tbluser WHERE id = ?");
                            $userStmt->execute([$uid]);
                            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
                            $profileFile = __DIR__ . '/../../uploads/profile/' . $user['profile_photo'];
                            $avatar = (!empty($user['profile_photo']) && file_exists($profileFile))
                              ? '/projectasset/uploads/profile/' . $user['profile_photo']
                              : '/projectasset/media/asset-corp.png';
                            ?>
                            <img src="<?= htmlspecialchars($avatar) ?>" alt="<?= htmlspecialchars($user['name'] ?? 'User') ?>"
                              title="<?= htmlspecialchars($user['name'] ?? 'User') ?>"
                              class="w-6 h-6 rounded-full object-cover border-2 border-white">
                            <?php
                            $displayed++;
                          }
                          if (count($shared_with_ids) > 3) {
                            echo '<span class="text-xs">+' . (count($shared_with_ids) - 3) . '</span>';
                          }
                        }
                        ?>
                      </span>
                    </div>
                  </a>
                <?php endforeach; ?>
              </div>

              <!-- Recycle Bin -->
              <a href="retrieval.view.php" class="block no-underline">
                <div class="sidebar-card text-center cursor-pointer hover:bg-red-50">
                  <i class="fa fa-trash text-2xl mb-2 text-red-500"></i>
                  <div class="font-semibold text-slate-800 mb-1">Recycle Bin</div>
                  <small class="text-slate-500">View & restore deleted files</small>
                </div>
              </a>
            </div>
          </div>
        </div>
        </div>
      </main>
    </div>
  </div>

  <!-- Add Folder Modal -->
  <div class="modal fade" id="addFolderModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="addEditFolderForm" method="POST" enctype="multipart/form-data">
          <div class="modal-header">
            <h5 class="modal-title" id="addFolderModalLabel">Add New Folder</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="edit_folder_id" id="edit_folder_id">
            <div class="mb-3">
              <label class="form-label">Folder Name</label>
              <input type="text" class="form-control" name="folder_name" id="folder_name" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Folder Icon</label>
              <select class="form-control" name="folder_icon" id="folder_icon">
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
                <option value="upload">Upload Image/Icon</option>
              </select>
            </div>
            <input type="file" class="form-control mb-3" name="folder_icon_file" id="folder_icon_file" accept="image/*" style="display:none;">
            <div class="mb-3">
              <label class="form-label">Sharing</label>
              <select class="form-control" name="is_shared" id="folder_is_shared">
                <option value="0" selected>Private</option>
                <option value="1">Share with specific users</option>
              </select>
            </div>
            <div id="folderSharedUsersDiv" style="display:none;">
              <label class="form-label">Select users to share with:</label>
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
            <button type="submit" class="btn btn-success" id="addEditFolderBtn">Create</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add Files Modal -->
  <div class="modal fade" id="addFilesModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="uploadForm" enctype="multipart/form-data" method="POST">
          <div class="modal-header">
            <h5 class="modal-title">Add New Files</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Select Folder (optional):</label>
              <select class="form-control" name="folder_id" id="upload_folder_id">
                <option value="">No Folder (Private)</option>
                <?php foreach ($folders as $folder): ?>
                  <option value="<?= $folder['id'] ?>"><?= htmlspecialchars($folder['folder_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Choose Files:</label>
              <input type="file" class="form-control" name="user_files[]" multiple required
                accept=".pdf,.jpg,.jpeg,.png,.gif,.mp4,.avi,.mov">
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="is_file_shared" name="is_file_shared" value="1">
              <label class="form-check-label" for="is_file_shared">Share files with other users</label>
            </div>
            <div id="fileSharedUsersDiv" style="display:none;">
              <label class="form-label">Select users to share with:</label>
              <select class="form-control" name="file_shared_with[]" id="file_shared_with" multiple>
                <?php
                foreach ($users as $user) {
                  echo '<option value="' . $user['id'] . '">' . htmlspecialchars($user['name']) . '</option>';
                }
                ?>
              </select>
            </div>
            <input type="hidden" name="add_file" value="1">
            <div class="progress mb-2" style="height: 20px; display:none;" id="uploadProgressBarContainer">
              <div class="progress-bar bg-success" id="uploadProgressBar" role="progressbar" style="width: 0%">0%</div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-success">Upload</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <?php include 'components/toast/toast.php'; ?>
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

    document.querySelector('[data-bs-target="#addFolderModal"]').addEventListener('click', function () {
      document.getElementById('edit_folder_id').value = '';
      document.getElementById('folder_name').value = '';
      document.getElementById('folder_icon').value = 'fa-folder-open';
      document.getElementById('add_folder_flag').setAttribute('name', 'add_folder');
      document.getElementById('addEditFolderBtn').textContent = 'Create';
      document.getElementById('addFolderModalLabel').textContent = 'Add New Folder';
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
          progressBar.style.width = '100%';
          progressBar.textContent = 'Upload complete!';
          var modalEl = document.getElementById('addFilesModal');
          if (modalEl) {
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
          }
          fetch('?get_storage_info=1')
            .then(response => response.json())
            .then(data => {
              document.getElementById('storageLeft').textContent = data.storage_left + '% left';
              document.getElementById('storageBarFill').style.width = data.storage_percent + '%';
              document.getElementById('storageText').textContent = data.used_storage_gb + ' GB of ' + data.max_storage_gb + ' GB used';
            });
          form.reset();
          progressBarContainer.style.display = 'none';
          location.reload();
        } else {
          progressBar.style.width = '100%';
          progressBar.textContent = 'Error!';
        }
      };
      xhr.open('POST', '');
      xhr.send(formData);
    };
  </script>
</body>
</html>
