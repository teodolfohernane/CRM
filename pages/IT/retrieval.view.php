<?php
require_once __DIR__ . '/../../config/db_connect.php';
if (session_status() === PHP_SESSION_NONE) { @session_start(); }

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

$user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'];
$user_type = $_SESSION['user_type'] ?? 'admin';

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
        $avatars .= '<img src="' . htmlspecialchars($avatar) . '" alt="' . htmlspecialchars($user['name'] ?? 'User') . '" title="' . htmlspecialchars($user['name'] ?? 'User') . '" class="w-7 h-7 rounded-full object-cover border-2 border-white -mr-2 shadow-sm">';
        $count++;
    }
    if (count($ids) > 3) {
        $avatars .= '<span class="ml-1 text-xs text-emerald-600 font-medium">+' . (count($ids) - 3) . '</span>';
    }
    return $avatars;
}
?>

<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Recycle Bin - IT Department</title>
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
            width: 16rem;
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
            min-width: 0;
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
        .deleted-item {
            background: #fff;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(60, 72, 88, 0.06);
            transition: all 0.3s ease;
            border: 1px solid #fee2e2;
            border-left: 4px solid #ef4444;
        }

        .deleted-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(60, 72, 88, 0.12);
        }

        .file-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .view-toggle-btn {
            padding: 8px 16px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #64748b;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .view-toggle-btn.active {
            background: #10b981;
            color: white;
            border-color: #10b981;
        }

        .view-toggle-btn:hover {
            background: #f1f5f9;
        }

        .view-toggle-btn.active:hover {
            background: #059669;
        }

        .danger-zone {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 1px solid #fca5a5;
        }

        .success-zone {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border: 1px solid #6ee7b7;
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
                        $hero_title = 'Recycle Bin';
                        $hero_subtitle = 'Restore or permanently delete your files and folders';
                        $hero_actions_html = '<a href="file_manager.view.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white/20 text-white border border-white/30 hover:bg-white/30 transition">
                            <span>⬅️</span>
                            <span>Back to File Manager</span>
                        </a>';
                        $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png';
                        include __DIR__ . '/includes/hero_banner.php';
                        ?>
                    </div>

                    <!-- Controls -->
                    <div class="mb-6 bg-white rounded-xl p-4 shadow-sm">
                        <div class="flex flex-col md:flex-row gap-4 items-start md:items-center justify-between">
                            <div class="flex gap-3 flex-1">
                                <form method="get" class="flex gap-2 flex-1">
                                    <input type="text" name="search" placeholder="Search deleted files..." 
                                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                                           class="form-control rounded-lg border-slate-300 flex-1">
                                    <button type="submit" class="btn btn-success rounded-lg">
                                        <i class="fa fa-search"></i>
                                    </button>
                                </form>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <div class="flex rounded-lg border border-slate-300 overflow-hidden">
                                    <button type="button" class="view-toggle-btn active" data-view="list" id="listViewBtn">
                                        <i class="fa fa-list"></i>
                                    </button>
                                    <button type="button" class="view-toggle-btn" data-view="grid" id="gridViewBtn">
                                        <i class="fa fa-th"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Bulk Actions -->
                        <?php if (!empty($retrieval_files)): ?>
                            <div class="mt-4 pt-4 border-t border-slate-200">
                                <div class="flex gap-3">
                                    <form method="POST" class="inline">
                                        <button type="submit" name="restore_all" 
                                                class="btn btn-success rounded-lg success-zone"
                                                onclick="return confirm('Restore all deleted files?');">
                                            <i class="fa fa-undo me-1"></i> Restore All
                                        </button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <button type="submit" name="clear_all" 
                                                class="btn btn-danger rounded-lg danger-zone"
                                                onclick="return confirm('Permanently delete all deleted files? This cannot be undone.');">
                                            <i class="fa fa-trash me-1"></i> Clear All
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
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
                        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-slate-50 border-b border-slate-200">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Type</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Size</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Shared With</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Deleted</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-slate-200">
                                        <?php foreach ($combined as $item): ?>
                                            <tr class="hover:bg-red-50">
                                                <td class="px-6 py-4">
                                                    <?php if ($item['type'] === 'folder'): ?>
                                                        <i class="fa fa-folder text-yellow-500 text-xl"></i>
                                                    <?php else: ?>
                                                        <div class="file-icon bg-blue-100 text-blue-600">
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
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="font-medium text-slate-900">
                                                        <?= htmlspecialchars($item['type'] === 'folder' ? $item['folder_name'] : $item['file_name']) ?>
                                                    </div>
                                                    <div class="text-sm text-red-600"><?= ucfirst($item['type']) ?> (Deleted)</div>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-slate-600">
                                                    <?= $item['type'] === 'file' ? formatSize($item['file_size']) : '-' ?>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center">
                                                        <?= $item['type'] === 'file' ? renderAvatars($item['shared_with'] ?? '') : '-' ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-slate-600">
                                                    <?= date('M j, Y', strtotime($item['deleted_at'])) ?>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center gap-2">
                                                        <?php if ($item['type'] === 'folder'): ?>
                                                            <form method="POST" class="inline">
                                                                <input type="hidden" name="restore_folder_id" value="<?= $item['id'] ?>">
                                                                <button type="submit" 
                                                                        class="text-emerald-600 hover:text-emerald-700"
                                                                        onclick="return confirm('Restore this folder and all files inside?');"
                                                                        title="Restore">
                                                                    <i class="fa fa-undo"></i>
                                                                </button>
                                                            </form>
                                                            <form method="POST" class="inline">
                                                                <input type="hidden" name="permanent_delete_folder_id" value="<?= $item['id'] ?>">
                                                                <button type="submit" 
                                                                        class="text-red-500 hover:text-red-700"
                                                                        onclick="return confirm('Permanently delete this folder and all its files? This cannot be undone.');"
                                                                        title="Delete Forever">
                                                                    <i class="fa fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <form method="POST" class="inline">
                                                                <input type="hidden" name="restore_file_id" value="<?= $item['id'] ?>">
                                                                <button type="submit" 
                                                                        class="text-emerald-600 hover:text-emerald-700"
                                                                        onclick="return confirm('Restore this file?');"
                                                                        title="Restore">
                                                                    <i class="fa fa-undo"></i>
                                                                </button>
                                                            </form>
                                                            <form method="POST" class="inline">
                                                                <input type="hidden" name="permanent_delete_file_id" value="<?= $item['id'] ?>">
                                                                <input type="hidden" name="log_id" value="<?= $item['log_id'] ?>">
                                                                <button type="submit" 
                                                                        class="text-red-500 hover:text-red-700"
                                                                        onclick="return confirm('Permanently delete this file? This cannot be undone.');"
                                                                        title="Delete Forever">
                                                                    <i class="fa fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($combined)): ?>
                                            <tr>
                                                <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                                    <i class="fa fa-trash-o text-6xl mb-4 block"></i>
                                                    <p class="text-lg">Recycle bin is empty</p>
                                                    <p class="text-sm">Deleted files will appear here for 30 days</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Grid View -->
                    <div id="gridView" class="view-section" style="display: none;">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                            <?php foreach ($combined as $item): ?>
                                <div class="deleted-item text-center">
                                    <?php if ($item['type'] === 'folder'): ?>
                                        <div class="file-icon bg-yellow-100 text-yellow-600 mx-auto mb-3">
                                            <i class="fa fa-folder"></i>
                                        </div>
                                        <div class="font-medium text-slate-900 mb-1 truncate"><?= htmlspecialchars($item['folder_name']) ?></div>
                                        <div class="text-sm text-red-600 mb-2">Folder (Deleted)</div>
                                        <div class="text-xs text-slate-400 mb-3"><?= date('M j, Y', strtotime($item['deleted_at'])) ?></div>
                                        <div class="flex justify-center gap-2">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="restore_folder_id" value="<?= $item['id'] ?>">
                                                <button type="submit" 
                                                        class="btn btn-sm btn-outline-success"
                                                        onclick="return confirm('Restore this folder and all files inside?');">
                                                    <i class="fa fa-undo"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="permanent_delete_folder_id" value="<?= $item['id'] ?>">
                                                <button type="submit" 
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Permanently delete this folder and all its files? This cannot be undone.');">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <div class="file-icon bg-blue-100 text-blue-600 mx-auto mb-3">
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
                                        <div class="font-medium text-slate-900 mb-1 truncate"><?= htmlspecialchars($item['file_name']) ?></div>
                                        <div class="text-sm text-slate-500 mb-1"><?= formatSize($item['file_size']) ?></div>
                                        <div class="text-sm text-red-600 mb-2">File (Deleted)</div>
                                        <div class="flex justify-center mb-3">
                                            <?= renderAvatars($item['shared_with'] ?? '') ?>
                                        </div>
                                        <div class="text-xs text-slate-400 mb-3"><?= date('M j, Y', strtotime($item['deleted_at'])) ?></div>
                                        <div class="flex justify-center gap-2">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="restore_file_id" value="<?= $item['id'] ?>">
                                                <button type="submit" 
                                                        class="btn btn-sm btn-outline-success"
                                                        onclick="return confirm('Restore this file?');">
                                                    <i class="fa fa-undo"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="inline">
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
                            <?php endforeach; ?>
                            <?php if (empty($combined)): ?>
                                <div class="col-span-full text-center py-12 text-slate-500">
                                    <i class="fa fa-trash-o text-6xl mb-4"></i>
                                    <p class="text-lg">Recycle bin is empty</p>
                                    <p class="text-sm">Deleted files will appear here for 30 days</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                </div>
            </main>
        </div>
    </div>

    <?php include 'components/toast/toast.php'; ?>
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
</body>
</html>
