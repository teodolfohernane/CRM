<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../sign-in.php");
  exit();
}

// Allow access if user_type is 'dispatch' (tbladmin)
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'dispatch') {
    header("Location: ../sign-in.php");
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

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
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>File Manager - Dispatch</title>
  <?php include 'includes/header_includes.php'; ?>
  <style>
    body {
      font-family: 'Inter', Arial, sans-serif;
      background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
      min-height: 100vh;
    }

    .file-card {
      border-radius: 24px;
      background: rgba(255, 255, 255, 0.55);
      padding: 1.5rem;
      box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
      text-align: center;
      min-width: 120px;
      margin-bottom: 1.5rem;
      transition: all 0.3s ease;
      backdrop-filter: blur(8px);
    }

    .file-card:hover {
      transform: translateY(-4px) scale(1.02);
      box-shadow: 0 12px 40px rgba(44, 62, 80, 0.16);
    }

    .file-card .fa {
      font-size: 2rem;
      margin-bottom: 0.5rem;
      color: #232946;
    }

    .recent-file {
      background: rgba(255, 255, 255, 0.7);
      border-radius: 24px;
      padding: 1.5rem;
      display: flex;
      align-items: center;
      margin-bottom: 1rem;
      box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
      transition: all 0.3s ease;
      backdrop-filter: blur(8px);
    }

    .recent-file:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 40px rgba(44, 62, 80, 0.16);
    }

    .recent-file .icon {
      font-size: 2.5rem;
      margin-right: 1.5rem;
      color: #232946;
    }

    .recent-file .file-info {
      flex: 1;
    }

    .recent-file .file-meta {
      color: #4f5d75;
      font-size: 0.95rem;
    }

    .recent-file .fa-download {
      color: #3a86ff;
      cursor: pointer;
      margin-right: 1rem;
      font-size: 1.2rem;
    }

    .recent-file .fa-trash {
      color: #ff006e;
      cursor: pointer;
      margin-right: 1rem;
      font-size: 1.2rem;
    }

    .recent-file .fa-ellipsis-h {
      color: #4f5d75;
      cursor: pointer;
      font-size: 1.2rem;
    }

    .sidebar-card {
      background: rgba(255, 255, 255, 0.7);
      border-radius: 24px;
      padding: 2rem 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
      transition: all 0.3s ease;
      backdrop-filter: blur(8px);
    }

    .sidebar-card:hover {
      transform: translateY(-4px) scale(1.02);
      box-shadow: 0 12px 40px rgba(44, 62, 80, 0.16);
    }

    .storage-bar-bg {
      background: rgba(255, 255, 255, 0.5);
      border-radius: 12px;
      height: 12px;
      width: 100%;
      margin-top: 0.5rem;
      margin-bottom: 0.5rem;
    }

    .storage-bar-fill {
      background: linear-gradient(135deg, #3a86ff 0%, #4361ee 100%);
      border-radius: 12px;
      height: 12px;
      transition: width 0.3s ease;
    }

    .shared-folder {
      border-radius: 16px;
      padding: 1rem;
      margin-bottom: 0.75rem;
      color: #232946;
      font-weight: 600;
      display: flex;
      align-items: center;
      justify-content: space-between;
      transition: all 0.3s ease;
      background: rgba(255, 255, 255, 0.5);
    }

    .shared-folder:hover {
      transform: translateX(4px);
      background: rgba(255, 255, 255, 0.8);
    }

    .folder-actions-dropdown {
      opacity: 0;
      transition: opacity 0.2s;
    }

    .folder-actions-dropdown[style*="display: block"] {
      opacity: 1 !important;
    }

    /* Dispatch specific styling */
    .dispatch-gradient {
      background: linear-gradient(135deg, #3a86ff 0%, #4361ee 100%);
    }

    .dispatch-light-gradient {
      background: linear-gradient(135deg, #eebbc3 0%, #a3cef1 100%);
    }

    .btn-primary {
      background: linear-gradient(135deg, #3a86ff 0%, #4361ee 100%);
      border: none;
      border-radius: 12px;
      padding: 0.75rem 1.5rem;
      font-weight: 600;
    }

    .btn-primary:hover {
      background: linear-gradient(135deg, #2a76ef 0%, #3356de 100%);
      transform: translateY(-2px);
    }

    /* Modal and Form Styling */
    .modal-content {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 24px;
      box-shadow: 0 12px 40px rgba(44, 62, 80, 0.2);
      border: none;
    }

    .modal-header {
      background: rgba(255, 255, 255, 0.9);
      border-bottom: 1px solid rgba(35, 41, 70, 0.1);
      border-radius: 24px 24px 0 0;
    }

    .modal-title {
      color: #232946 !important;
      font-weight: 700 !important;
      font-size: 1.3rem !important;
    }

    .modal-body {
      background: rgba(255, 255, 255, 0.9);
      color: #232946;
    }

    .modal-footer {
      background: rgba(255, 255, 255, 0.9);
      border-top: 1px solid rgba(35, 41, 70, 0.1);
      border-radius: 0 0 24px 24px;
    }

    .form-label {
      color: #232946 !important;
      font-weight: 600 !important;
      font-size: 1rem !important;
    }

    .form-control {
      background: rgba(255, 255, 255, 0.8);
      border: 1px solid rgba(35, 41, 70, 0.2);
      border-radius: 12px;
      color: #232946;
      font-weight: 500;
    }

    .form-control:focus {
      background: rgba(255, 255, 255, 0.95);
      border-color: #3a86ff;
      box-shadow: 0 0 0 0.2rem rgba(58, 134, 255, 0.25);
      color: #232946;
    }

    .form-check-label {
      color: #232946 !important;
      font-weight: 500 !important;
    }

    /* Ensure all labels in modals are visible */
    .modal label {
      color: #232946 !important;
      font-weight: 600 !important;
      font-size: 1rem !important;
    }

    .modal .form-label {
      color: #232946 !important;
      font-weight: 600 !important;
      font-size: 1rem !important;
      margin-bottom: 0.5rem !important;
    }

    /* Dispatch Sidebar Styling */
    .sidebar {
      min-height: 100vh;
      background: #232946;
      color: #fff;
      padding: 2rem 1rem 1rem 1rem;
      box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08);
    }

    @media (max-width: 991px) {
      .sidebar {
        min-height: auto;
        padding: 1rem;
        border-radius: 0 0 24px 24px;
      }
    }

    .sidebar .sidebar-title {
      font-size: 1.5rem;
      font-weight: 700;
      margin-bottom: 2.5rem;
      color: #eebbc3;
      letter-spacing: 1px;
    }

    .sidebar .nav-link {
      color: #b8c1ec;
      font-weight: 500;
      margin-bottom: 1.2rem;
      border-radius: 12px;
      transition: background 0.2s, color 0.2s;
    }

    .sidebar .nav-link.active,
    .sidebar .nav-link:hover {
      background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
      color: #232946;
    }

    .sidebar .nav-link i {
      min-width: 22px;
      text-align: center;
    }

    /* Custom scrollbar hiding for dispatch */
    .main-content {
      scrollbar-width: none;
      -ms-overflow-style: none;
    }

    .main-content::-webkit-scrollbar {
      display: none;
    }

    .sidebar {
      scrollbar-width: none;
      -ms-overflow-style: none;
    }

    .sidebar::-webkit-scrollbar {
      display: none;
    }
  </style>
</head>

<body>
  <!-- Message Notification Bar -->
  <?php include 'includes/message_notification.php'; ?>
  
  <div class="container-fluid">
    <div class="row">
      <!-- Sidebar -->
      <?php include 'includes/sidebar.php'; ?>

      <!-- Main Content -->
      <main class="col-md-10 ms-sm-auto px-md-4">
        <!-- Header -->
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
          <h1 class="h2">File Manager</h1>
          <div class="btn-toolbar mb-2 mb-md-0">
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-search"></i></span>
              <input type="text" class="form-control" placeholder="Search files...">
            </div>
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
                        <img src="/projectasset/uploads/folder_icons/<?= htmlspecialchars($folder['folder_icon']) ?>"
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
                  <i class="fa fa-ellipsis-h folder-more-btn"
                    style="cursor:pointer; position:absolute; top:10px; right:10px; z-index:2;" title="More"
                    data-folder-id="<?= $folder['id'] ?>"></i>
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
              <div class="file-card dispatch-light-gradient d-flex align-items-center justify-content-center"
                style="cursor:pointer;" data-bs-toggle="modal" data-bs-target="#addFolderModal">
                <i class="fa fa-plus text-primary"></i>
              </div>
            </div>
          </div>

          <!-- Files in selected folder -->
          <div class="mb-4">
            <h5 class="mb-3 fw-bold">Recent Files</h5>
            <?php if (empty($files)): ?>
              <div class="text-center py-5 text-muted">
                <i class="fa fa-file-o fa-3x mb-3"></i>
                <p>No files found.</p>
              </div>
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
        <div class="col-lg-3">
          <!-- Add new files -->
          <div class="sidebar-card text-center mb-4 dispatch-gradient text-white" style="cursor:pointer;" 
               data-bs-toggle="modal" data-bs-target="#addFilesModal">
            <i class="fa fa-file-upload fa-3x mb-3"></i>
            <div class="fw-bold mb-2">Add new files</div>
            <small>Upload files to your storage</small>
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
                        $profileFile = __DIR__ . '/../../uploads/profile/' . $user['profile_photo'];
                        $avatar = (!empty($user['profile_photo']) && file_exists($profileFile))
                          ? '/projectasset/uploads/profile/' . $user['profile_photo']
                          : '/projectasset/media/asset-corp.png';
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
      </div>

      </div>

  <!-- Add Folder Modal -->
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
            <select class="form-control mb-3" name="folder_icon" id="folder_icon" required>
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
            <select class="form-control mb-3" name="is_shared" id="folder_is_shared" required>
              <option value="0" selected>Private</option>
              <option value="1">Share with specific users</option>
            </select>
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
            <button type="submit" class="btn btn-primary" id="addEditFolderBtn">Create</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add Files Modal -->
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
              <label class="form-label">Select users to share with:</label>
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
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary">Upload</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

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
              document.getElementById('storageText').textContent = data.used_storage_gb + ' GB are used out of ' + data.max_storage_gb + ' GB';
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
      </main>
    </div>
  </div>
</body>
</html>
