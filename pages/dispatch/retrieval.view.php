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

// FOLDER RESTORE/DELETE LOGIC
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['restore_folder_id'])) {
        $fid = intval($_POST['restore_folder_id']);
        $stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 0 WHERE id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE folder_id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("SELECT id FROM tbl_files WHERE folder_id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $file_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($file_ids as $file_id) {
            $stmtLog = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_by = ?, restored_at = NOW() WHERE file_id = ? AND restored_at IS NULL");
            $stmtLog->execute([$user_id, $file_id]);
        }
        header("Location: retrieval.view.php");
        exit();
    }
    
    if (isset($_POST['permanent_delete_folder_id'])) {
        $fid = intval($_POST['permanent_delete_folder_id']);
        $stmt = $conn->prepare("DELETE FROM tbl_files WHERE folder_id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("DELETE FROM tbl_folders WHERE id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE folder_id = ?");
        $stmt->execute([$fid]);
        header("Location: retrieval.view.php");
        exit();
    }
    
    // FILE RESTORE/DELETE LOGIC
    $stmt = $conn->prepare("
        SELECT f.id, l.id AS log_id
        FROM tbl_file_deletion_log l
        JOIN tbl_files f ON l.file_id = f.id
        WHERE f.user_id = ? AND f.is_deleted = 1
          AND l.restored_at IS NULL
          AND l.deleted_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $stmt->execute([$user_id]);
    $bulk_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $ids = array_column($bulk_files, 'id');
    $log_ids = array_column($bulk_files, 'log_id');

    if (isset($_POST['restore_all']) && $ids && $log_ids) {
        $conn->beginTransaction();
        $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")")->execute($ids);
        $conn->prepare("UPDATE tbl_file_deletion_log SET restored_by = ?, restored_at = NOW() WHERE id IN (" . implode(',', array_fill(0, count($log_ids), '?')) . ")")->execute(array_merge([$user_id], $log_ids));
        $conn->commit();
        header("Location: retrieval.view.php");
        exit();
    }
    
    if (isset($_POST['clear_all']) && $ids && $log_ids) {
        $conn->beginTransaction();
        $conn->prepare("DELETE FROM tbl_files WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")")->execute($ids);
        $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE id IN (" . implode(',', array_fill(0, count($log_ids), '?')) . ")")->execute($log_ids);
        $conn->commit();
        header("Location: retrieval.view.php");
        exit();
    }
    
    if (isset($_POST['restore_file_id'])) {
        $fid = intval($_POST['restore_file_id']);
        $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_by = ?, restored_at = NOW() WHERE file_id = ? AND restored_at IS NULL");
        $stmt->execute([$user_id, $fid]);
        header("Location: retrieval.view.php");
        exit();
    }
    
    if (isset($_POST['permanent_delete_file_id']) && isset($_POST['log_id'])) {
        $fid = intval($_POST['permanent_delete_file_id']);
        $lid = intval($_POST['log_id']);
        $stmt = $conn->prepare("DELETE FROM tbl_files WHERE id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE id = ?");
        $stmt->execute([$lid]);
        header("Location: retrieval.view.php");
        exit();
    }
}

// Fetch deleted folders
$stmt = $conn->prepare("SELECT * FROM tbl_folders WHERE user_id = ? AND is_deleted = 1 ORDER BY id DESC");
$stmt->execute([$user_id]);
$retrieval_folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Search functionality for files
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "
    SELECT f.*, l.id AS log_id, l.deleted_at
    FROM tbl_file_deletion_log l
    JOIN tbl_files f ON l.file_id = f.id
    WHERE f.user_id = ? AND f.is_deleted = 1
      AND l.restored_at IS NULL
      AND l.deleted_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
";
$params = [$user_id];
if ($search) {
    $sql .= " AND f.file_name LIKE ?";
    $params[] = "%$search%";
}
$sql .= " ORDER BY l.deleted_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$retrieval_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper for file size
function formatSize($bytes)
{
    if ($bytes >= 1099511627776)
        return round($bytes / 1099511627776, 2) . ' TB';
    if ($bytes >= 1073741824)
        return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576)
        return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)
        return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

// Helper for avatars (shared users)
function renderAvatars($shared_with)
{
    if (!$shared_with)
        return '';
    $ids = json_decode($shared_with, true);
    if (!is_array($ids))
        return '';
    global $conn;
    $avatars = '';
    $count = 0;
    foreach ($ids as $uid) {
        if ($count >= 3)
            break;
        $stmt = $conn->prepare("SELECT name, profile_photo FROM tbluser WHERE id = ?");
        $stmt->execute([$uid]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $avatar = (!empty($user['profile_photo']) && file_exists('../../uploads/profile/' . $user['profile_photo']))
            ? '../../uploads/profile/' . $user['profile_photo']
            : '../../media/asset-corp.png';
        $avatars .= '<img src="' . htmlspecialchars($avatar) . '" alt="' . htmlspecialchars($user['name'] ?? 'User') . '" title="' . htmlspecialchars($user['name'] ?? 'User') . '" style="width:28px;height:28px;border-radius:50%;object-fit:cover;border:2px solid #fff;margin-right: -8px;">';
        $count++;
    }
    if (count($ids) > 3) {
        $avatars .= '<span style="margin-left:4px;font-size:13px;color:#555;">+' . (count($ids) - 3) . '</span>';
    }
    return $avatars;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Recycle Bin - Dispatch</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }

        .deleted-item {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 24px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            transition: all 0.3s ease;
            border-left: 4px solid #ff006e;
            backdrop-filter: blur(8px);
            color: #232946;
        }

        .deleted-item:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 40px rgba(44, 62, 80, 0.16);
            background: rgba(255, 255, 255, 0.95);
        }

        .file-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #fff;
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.10);
        }

        .view-toggle-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            background: rgba(255, 255, 255, 0.9);
            color: #232946;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 600;
            backdrop-filter: blur(8px);
        }

        .view-toggle-btn.active {
            background: linear-gradient(135deg, #3a86ff 0%, #4361ee 100%);
            color: white;
        }

        .view-toggle-btn:hover {
            background: rgba(255, 255, 255, 0.95);
            transform: translateY(-2px);
            color: #232946;
        }

        .view-toggle-btn.active:hover {
            background: linear-gradient(135deg, #2a76ef 0%, #3356de 100%);
        }

        .danger-zone {
            background: linear-gradient(135deg, #ff006e 0%, #eebbc3 100%);
            border: none;
            color: #fff;
        }

        .success-zone {
            background: linear-gradient(135deg, #43ea7f 0%, #2ecc40 100%);
            border: none;
            color: #fff;
        }

        .dispatch-gradient {
            background: linear-gradient(135deg, #3a86ff 0%, #4361ee 100%);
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

        .btn-success {
            background: linear-gradient(135deg, #43ea7f 0%, #2ecc40 100%);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff006e 0%, #eebbc3 100%);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
        }

        .card {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            backdrop-filter: blur(8px);
            border: none;
            color: #232946;
        }

        .table {
            background: transparent;
        }

        .table th {
            background: rgba(255, 255, 255, 0.8);
            border: none;
            color: #232946;
            font-weight: 700;
        }

        .table td {
            border: none;
            color: #232946;
            font-weight: 500;
        }

        .text-muted {
            color: #4f5d75 !important;
            font-weight: 500;
        }

        .font-weight-bold {
            color: #232946 !important;
            font-weight: 700;
        }

        .text-sm {
            color: #232946 !important;
            font-weight: 500;
        }

        .h2 {
            color: #232946 !important;
            font-weight: 700;
        }

        .h5 {
            color: #232946 !important;
            font-weight: 600;
        }

        .h6 {
            color: #232946 !important;
            font-weight: 600;
        }

        .badge {
            font-weight: 600;
        }

        .btn-outline-success {
            color: #43ea7f;
            border-color: #43ea7f;
            font-weight: 600;
        }

        .btn-outline-danger {
            color: #ff006e;
            border-color: #ff006e;
            font-weight: 600;
        }

        .btn-outline-primary {
            color: #3a86ff;
            border-color: #3a86ff;
            font-weight: 600;
        }

        .btn-outline-secondary {
            color: #4f5d75;
            border-color: #4f5d75;
            font-weight: 600;
        }

        .card-header {
            background: rgba(255, 255, 255, 0.8) !important;
            border-bottom: 1px solid rgba(35, 41, 70, 0.1) !important;
            color: #232946 !important;
        }

        .card-header h6 {
            color: #232946 !important;
            font-weight: 700 !important;
            font-size: 1.1rem !important;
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

        /* Custom scrollbar hiding */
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
                    <h1 class="h2">Recycle Bin</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" placeholder="Search deleted files...">
                        </div>
                    </div>
                </div>
            <!-- Controls -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <form method="get" class="row g-2 align-items-center">
                                        <div class="col">
                                            <input type="text" name="search" placeholder="Search deleted files..." 
                                                   value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                                                   class="form-control">
                                        </div>
                                        <div class="col-auto">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-search"></i> Search
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-md-4 text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-2">
                                        <div class="btn-group" role="group">
                                            <button type="button" class="view-toggle-btn active" data-view="list" id="listViewBtn">
                                                <i class="fa fa-list"></i>
                                            </button>
                                            <button type="button" class="view-toggle-btn" data-view="grid" id="gridViewBtn">
                                                <i class="fa fa-th"></i>
                                            </button>
                                        </div>

                                        <a href="file_manager.view.php" class="btn btn-sm btn-secondary">
                                            ← Back
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Bulk Actions -->
                            <?php if (!empty($retrieval_files)): ?>
                                <div class="mt-3 pt-3 border-top">
                                    <div class="d-flex gap-2">
                                        <form method="POST" class="d-inline">
                                            <button type="submit" name="restore_all" 
                                                    class="btn btn-success btn-sm success-zone"
                                                    onclick="return confirm('Restore all deleted files?');">
                                                <i class="fa fa-undo me-1"></i> Restore All
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <button type="submit" name="clear_all" 
                                                    class="btn btn-danger btn-sm danger-zone"
                                                    onclick="return confirm('Permanently delete all deleted files? This cannot be undone.');">
                                                <i class="fa fa-trash me-1"></i> Clear All
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php
            // Merge folders and files into one array with a type indicator
            $combined = [];
            foreach ($retrieval_folders as $folder) {
                $combined[] = [
                    'type' => 'folder',
                    'id' => $folder['id'],
                    'folder_name' => $folder['folder_name'],
                    'deleted_at' => $folder['created_at'] // Using created_at as fallback since deleted_at might not exist
                ];
            }
            foreach ($retrieval_files as $file) {
                $combined[] = [
                    'type' => 'file',
                    'id' => $file['id'],
                    'file_name' => $file['file_name'],
                    'file_size' => $file['file_size'],
                    'shared_with' => $file['shared_with'],
                    'deleted_at' => $file['deleted_at'],
                    'log_id' => $file['log_id']
                ];
            }
            // Sort by deleted_at descending
            usort($combined, function ($a, $b) {
                return strtotime($b['deleted_at']) <=> strtotime($a['deleted_at']);
            });
            ?>

            <!-- List View -->
            <div id="listView" class="view-section">
                <div class="card">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <h6>Deleted Files & Folders</h6>
                    </div>
                    <div class="card-body px-0 pt-0 pb-2">
                        <div class="table-responsive p-0">
                            <table class="table align-items-center mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center"></th>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>File Size</th>
                                        <th>Shared With</th>
                                        <th>Deleted At</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($combined as $item): ?>
                                        <tr>
                                            <td class="align-middle text-center">
                                                <?php if ($item['type'] === 'folder'): ?>
                                                    <i class="fa fa-folder text-warning"></i>
                                                <?php else: ?>
                                                    <i class="fa fa-file-alt text-primary"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle">
                                                <span class="text-sm font-weight-bold">
                                                    <?= htmlspecialchars($item['type'] === 'folder' ? $item['folder_name'] : $item['file_name']) ?>
                                                </span>
                                            </td>
                                            <td class="align-middle">
                                                <span class="badge badge-sm bg-gradient-<?= $item['type'] === 'folder' ? 'warning' : 'info' ?>">
                                                    <?= ucfirst($item['type']) ?>
                                                </span>
                                            </td>
                                            <td class="align-middle text-sm">
                                                <?= $item['type'] === 'file' ? formatSize($item['file_size']) : '-' ?>
                                            </td>
                                            <td class="align-middle">
                                                <?= $item['type'] === 'file' ? renderAvatars($item['shared_with'] ?? '') : '-' ?>
                                            </td>
                                            <td class="align-middle text-sm">
                                                <?= date('M j, Y', strtotime($item['deleted_at'])) ?>
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group">
                                                    <?php if ($item['type'] === 'folder'): ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="restore_folder_id" value="<?= $item['id'] ?>">
                                                            <button type="submit" 
                                                                    class="btn btn-sm btn-outline-success"
                                                                    onclick="return confirm('Restore this folder and all files inside?');"
                                                                    title="Restore">
                                                                <i class="fas fa-undo"></i>
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="permanent_delete_folder_id" value="<?= $item['id'] ?>">
                                                            <button type="submit" 
                                                                    class="btn btn-sm btn-outline-danger"
                                                                    onclick="return confirm('Permanently delete this folder and all its files? This cannot be undone.');"
                                                                    title="Delete Forever">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="restore_file_id" value="<?= $item['id'] ?>">
                                                            <button type="submit" 
                                                                    class="btn btn-sm btn-outline-success"
                                                                    onclick="return confirm('Restore this file?');"
                                                                    title="Restore">
                                                                <i class="fas fa-undo"></i>
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="permanent_delete_file_id" value="<?= $item['id'] ?>">
                                                            <input type="hidden" name="log_id" value="<?= $item['log_id'] ?>">
                                                            <button type="submit" 
                                                                    class="btn btn-sm btn-outline-danger"
                                                                    onclick="return confirm('Permanently delete this file? This cannot be undone.');"
                                                                    title="Delete Forever">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($combined)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-5">
                                                <i class="fa fa-trash-o fa-3x mb-3 d-block"></i>
                                                <p>Recycle bin is empty</p>
                                                <small>Deleted files will appear here for 30 days</small>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grid View -->
            <div id="gridView" class="view-section" style="display: none;">
                <div class="row g-3">
                    <?php foreach ($combined as $item): ?>
                        <div class="col-md-4 col-lg-3">
                            <div class="deleted-item text-center">
                                <?php if ($item['type'] === 'folder'): ?>
                                    <div class="file-icon bg-warning text-white mx-auto mb-3">
                                        <i class="fa fa-folder"></i>
                                    </div>
                                    <div class="font-weight-bold text-sm mb-1"><?= htmlspecialchars($item['folder_name']) ?></div>
                                    <div class="text-danger text-xs mb-2">Folder (Deleted)</div>
                                    <div class="text-xs text-muted mb-3"><?= date('M j, Y', strtotime($item['deleted_at'])) ?></div>
                                    <div class="btn-group">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="restore_folder_id" value="<?= $item['id'] ?>">
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-success"
                                                    onclick="return confirm('Restore this folder and all files inside?');">
                                                <i class="fa fa-undo"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="permanent_delete_folder_id" value="<?= $item['id'] ?>">
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Permanently delete this folder and all its files? This cannot be undone.');">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div class="file-icon bg-primary text-white mx-auto mb-3">
                                        <?php
                                        $ext = strtolower(pathinfo($item['file_name'], PATHINFO_EXTENSION));
                                        $icon = 'fa-file';
                                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif']))
                                            $icon = 'fa-image';
                                        elseif ($ext === 'pdf')
                                            $icon = 'fa-file-pdf';
                                        elseif (in_array($ext, ['mp4', 'avi', 'mov']))
                                            $icon = 'fa-video';
                                        elseif (in_array($ext, ['doc', 'docx']))
                                            $icon = 'fa-file-word';
                                        elseif (in_array($ext, ['xls', 'xlsx']))
                                            $icon = 'fa-file-excel';
                                        ?>
                                        <i class="fa <?= $icon ?>"></i>
                                    </div>
                                    <div class="font-weight-bold text-sm mb-1"><?= htmlspecialchars($item['file_name']) ?></div>
                                    <div class="text-muted text-xs mb-1"><?= formatSize($item['file_size']) ?></div>
                                    <div class="text-danger text-xs mb-2">File (Deleted)</div>
                                    <div class="mb-3"><?= renderAvatars($item['shared_with'] ?? '') ?></div>
                                    <div class="text-xs text-muted mb-3"><?= date('M j, Y', strtotime($item['deleted_at'])) ?></div>
                                    <div class="btn-group">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="restore_file_id" value="<?= $item['id'] ?>">
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-success"
                                                    onclick="return confirm('Restore this file?');">
                                                <i class="fa fa-undo"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="permanent_delete_file_id" value="<?= $item['id'] ?>">
                                            <input type="hidden" name="log_id" value="<?= $item['log_id'] ?>">
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Permanently delete this file? This cannot be undone.');">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($combined)): ?>
                        <div class="col-12 text-center text-muted py-5">
                            <i class="fa fa-trash-o fa-4x mb-4"></i>
                            <p class="h5">Recycle bin is empty</p>
                            <p>Deleted files will appear here for 30 days</p>
                        </div>
                    <?php endif; ?>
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
                                Asset Transport - Recycle Bin
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>

    <script>
        // View toggle
        document.querySelectorAll('.view-toggle-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.view-toggle-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const view = this.getAttribute('data-view');
                document.querySelectorAll('.view-section').forEach(sec => sec.style.display = 'none');
                document.getElementById(view + 'View').style.display = 'block';
            });
        });
    </script>
            </main>
        </div>
    </div>
</body>
</html>
