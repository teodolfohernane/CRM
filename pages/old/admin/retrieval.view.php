<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// --- USER ACCESS CHECK ---
if (!has_access('retrieval')) {
    header("Location: forbidden.view.php");
    exit();
}


if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

// --- FOLDER RESTORE/DELETE LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Restore folder and its files
    if (isset($_POST['restore_folder_id'])) {
        $fid = intval($_POST['restore_folder_id']);
        $stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 0 WHERE id = ?");
        $stmt->execute([$fid]);
        $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0 WHERE folder_id = ?");
        $stmt->execute([$fid]);
        header("Location: retrieval.view.php");
        exit();
    }
    // Permanently delete folder and its files
    if (isset($_POST['permanent_delete_folder_id'])) {
        $fid = intval($_POST['permanent_delete_folder_id']);
        $stmt = $conn->prepare("DELETE FROM tbl_files WHERE folder_id = ?");
        $stmt->execute([$fid]);
        $stmt = $conn->prepare("DELETE FROM tbl_folders WHERE id = ?");
        $stmt->execute([$fid]);
        header("Location: retrieval.view.php");
        exit();
    }
    // --- FILE RESTORE/DELETE LOGIC ---
    // Fetch all eligible files for bulk actions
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
        $conn->prepare("UPDATE tbl_files SET is_deleted = 0 WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")")->execute($ids);
        $conn->prepare("UPDATE tbl_file_deletion_log SET restored_at = NOW() WHERE id IN (" . implode(',', array_fill(0, count($log_ids), '?')) . ")")->execute($log_ids);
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
    // Individual restore
    if (isset($_POST['restore_file_id'])) {
        $fid = intval($_POST['restore_file_id']);
        $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0 WHERE id = ?");
        $stmt->execute([$fid]);
        $stmt = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_at = NOW() WHERE file_id = ?");
        $stmt->execute([$fid]);
        header("Location: retrieval.view.php");
        exit();
    }
    // Individual permanent delete
    if (isset($_POST['permanent_delete_file_id']) && isset($_POST['log_id'])) {
        $fid = intval($_POST['permanent_delete_file_id']);
        $lid = intval($_POST['log_id']);
        $stmt = $conn->prepare("DELETE FROM tbl_files WHERE id = ?");
        $stmt->execute([$fid]);
        $stmt = $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE id = ?");
        $stmt->execute([$lid]);
        header("Location: retrieval.view.php");
        exit();
    }
}

// Fetch deleted folders
$stmt = $conn->prepare("SELECT * FROM tbl_folders WHERE user_id = ? AND is_deleted = 1 ORDER BY deleted_at DESC");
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
        return round($bytes / 1099511627776, 2) . ' tb';
    if ($bytes >= 1073741824)
        return round($bytes / 1073741824, 2) . ' gb';
    if ($bytes >= 1048576)
        return round($bytes / 1048576, 2) . ' mb';
    if ($bytes >= 1024)
        return round($bytes / 1024, 2) . ' kb';
    return $bytes . ' b';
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
        $avatar = (!empty($user['profile_photo']) && file_exists('../uploads/profile/' . $user['profile_photo']))
            ? '../uploads/profile/' . $user['profile_photo']
            : '../media/asset-corp.png';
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
    <title>Retrieval</title>
    <style>
        .file-img-thumb {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
            background: #f5f7fa;
        }

        .avatars img {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            margin-right: -8px;
            box-shadow: 0 1px 4px rgba(60, 72, 88, 0.10);
            background: #fff;
        }

        .avatars span {
            font-weight: 500;
            color: #3b82f6;
            margin-left: 2px;
        }

        .filename-col {
            font-weight: 600;
            color: #1e293b;
            max-width: 220px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .card .btn-group .btn {
            min-width: 36px;
        }

        .view-toggle.active,
        .view-toggle.btn-primary {
            background: #3b82f6 !important;
            color: #fff !important;
            border-color: #3b82f6 !important;
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="hero">
                    <h2>Retrieval</h2>
                    <p class="mb-0">Retrieve and manage your deleted folders and files here.</p>
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="get" class="row g-2 align-items-center">
                        <div class="col-auto flex-grow-1">
                            <input type="text" class="form-control rounded-3 shadow-sm" name="search"
                                placeholder="Search deleted files..."
                                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary px-4 rounded-3 shadow-sm">
                                <i class="fa fa-search me-1"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
                <div class="col-md-4 text-end d-flex align-items-center justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 view-toggle"
                        data-view="grid" id="gridViewBtn">
                        <i class="fa fa-th"></i> Grid View
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-3 view-toggle active"
                        data-view="list" id="listViewBtn">
                        <i class="fa fa-list"></i> List View
                    </button>
                </div>
            </div>



            <!-- List View -->
            <div id="listView" class="view-section">
                <div class="card mb-4">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <h6>Deleted Folders & Files</h6>
                        <div>
                            <form method="POST" style="display:inline;">
                                <button type="submit" name="restore_all" class="btn btn-success btn-sm me-2"
                                    onclick="return confirm('Restore all deleted files?');">
                                    <i class="fa fa-undo"></i> Restore All
                                </button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <button type="submit" name="clear_all" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Permanently delete all deleted files? This cannot be undone.');">
                                    <i class="fa fa-trash"></i> Clear All
                                </button>
                            </form>
                        </div>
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
                                        <th>User Permission</th>
                                        <th>Deleted At</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Merge folders and files into one array with a type indicator
                                    $combined = [];
                                    foreach ($retrieval_folders as $folder) {
                                        $combined[] = [
                                            'type' => 'folder',
                                            'id' => $folder['id'],
                                            'folder_name' => $folder['folder_name'],
                                            'deleted_at' => $folder['deleted_at']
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

                                    <?php foreach ($combined as $item): ?>
                                        <tr>
                                            <td class="align-middle text-center">
                                                <?php if ($item['type'] === 'folder'): ?>
                                                    <i class="fa fa-folder text-warning"></i>
                                                <?php else: ?>
                                                    <i class="fa fa-file-alt text-primary"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle filename-col">
                                                <?= htmlspecialchars($item['type'] === 'folder' ? $item['folder_name'] : $item['file_name']) ?>
                                            </td>
                                            <td class="align-middle">
                                                <?= ucfirst($item['type']) ?>
                                            </td>
                                            <td class="align-middle">
                                                <?= $item['type'] === 'file' ? formatSize($item['file_size']) : '-' ?>
                                            </td>
                                            <td class="align-middle avatars">
                                                <?= $item['type'] === 'file' ? renderAvatars($item['shared_with']) : '-' ?>
                                            </td>
                                            <td class="align-middle">
                                                <?= date('Y/m/d', strtotime($item['deleted_at'])) ?>
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group">
                                                    <?php if ($item['type'] === 'folder'): ?>
                                                        <a href="process/process_retrieval_restore_folder.php?id=<?= $item['id'] ?>"
                                                            class="btn btn-sm btn-info" title="Restore"
                                                            onclick="return confirm('Restore this folder and all files inside?');">
                                                            <i class="fas fa-undo"></i>
                                                        </a>
                                                        <a href="process/process_retrieval_delete_folder.php?id=<?= $item['id'] ?>"
                                                            class="btn btn-sm btn-danger" title="Delete"
                                                            onclick="return confirm('Permanently delete this folder and all its files? This cannot be undone.');">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="process/process_retrieval_restore.php?id=<?= $item['id'] ?>"
                                                            class="btn btn-sm btn-info" title="Restore"
                                                            onclick="return confirm('Restore this file?');">
                                                            <i class="fas fa-undo"></i>
                                                        </a>
                                                        <a href="process/process_retrieval_delete.php?id=<?= $item['id'] ?>&log_id=<?= $item['log_id'] ?>"
                                                            class="btn btn-sm btn-danger" title="Delete"
                                                            onclick="return confirm('Permanently delete this file? This cannot be undone.');">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($combined)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No deleted folders or files in
                                                the
                                                last 30 days.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grid View -->
            <div id="gridView" class="view-section" style="display:none;">
                <div class="row g-3">
                    <?php foreach ($combined as $item): ?>
                        <div class="col-md-4 col-lg-3">
                            <div class="card shadow-sm h-100">
                                <div class="card-body d-flex flex-column align-items-center justify-content-center">
                                    <?php if ($item['type'] === 'folder'): ?>
                                        <i class="fa fa-folder fa-3x text-warning mb-2"></i>
                                        <div class="fw-bold filename-col text-center mb-1">
                                            <?= htmlspecialchars($item['folder_name']) ?>
                                        </div>
                                        <div class="small text-muted mb-2"><?= date('Y/m/d', strtotime($item['deleted_at'])) ?>
                                        </div>
                                        <div class="btn-group">
                                            <a href="process/process_retrieval_restore_folder.php?id=<?= $item['id'] ?>"
                                                class="btn btn-sm btn-info" title="Restore"
                                                onclick="return confirm('Restore this folder and all files inside?');">
                                                <i class="fas fa-undo"></i>
                                            </a>
                                            <a href="process/process_retrieval_delete_folder.php?id=<?= $item['id'] ?>"
                                                class="btn btn-sm btn-danger" title="Delete"
                                                onclick="return confirm('Permanently delete this folder and all its files? This cannot be undone.');">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <i class="fa fa-file-alt fa-3x text-primary mb-2"></i>
                                        <div class="fw-bold filename-col text-center mb-1">
                                            <?= htmlspecialchars($item['file_name']) ?>
                                        </div>
                                        <div class="text-muted mb-1"><?= formatSize($item['file_size']) ?></div>
                                        <div class="avatars mb-2"><?= renderAvatars($item['shared_with']) ?></div>
                                        <div class="small text-muted mb-2"><?= date('Y/m/d', strtotime($item['deleted_at'])) ?>
                                        </div>
                                        <div class="btn-group">
                                            <a href="process/process_retrieval_restore.php?id=<?= $item['id'] ?>"
                                                class="btn btn-sm btn-info" title="Restore"
                                                onclick="return confirm('Restore this file?');">
                                                <i class="fas fa-undo"></i>
                                            </a>
                                            <a href="process/process_retrieval_delete.php?id=<?= $item['id'] ?>&log_id=<?= $item['log_id'] ?>"
                                                class="btn btn-sm btn-danger" title="Delete"
                                                onclick="return confirm('Permanently delete this file? This cannot be undone.');">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($combined)): ?>
                        <div class="col-12 text-center text-muted">No deleted folders or files in the last 30 days.</div>
                    <?php endif; ?>
                </div>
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
                                Retrieval
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>


    <script>
        // View toggle logic
        document.querySelectorAll('.view-toggle').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.view-toggle').forEach(b => b.classList.remove('btn-primary', 'active'));
                this.classList.add('btn-primary', 'active');
                let view = this.getAttribute('data-view');
                document.querySelectorAll('.view-section').forEach(sec => sec.style.display = 'none');
                document.getElementById(view + 'View').style.display = '';
            });
        });

        // Checkbox toggle for list view
        function toggleAll(box) {
            document.querySelectorAll('#listView tbody input[type="checkbox"]').forEach(cb => cb.checked = box.checked);
        }
    </script>
    </body>

</html>