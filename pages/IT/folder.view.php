<?php
require_once __DIR__ . '/../../config/db_connect.php';
if (session_status() === PHP_SESSION_NONE) { @session_start(); }

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

$user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'];
$user_type = $_SESSION['user_type'] ?? 'admin';

// Get selected folder
$selected_folder_id = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : null;

// Fetch folders for sidebar/filter
$stmt = $conn->prepare("SELECT id, folder_name FROM tbl_folders WHERE user_id = ? AND is_deleted = 0 ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch files for this folder (or all if no folder selected)
if ($selected_folder_id) {
    if ($search) {
        $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND folder_id = ? AND is_deleted = 0 AND file_name LIKE ? ORDER BY uploaded_at DESC");
        $stmt->execute([$user_id, $selected_folder_id, "%$search%"]);
    } else {
        $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND folder_id = ? AND is_deleted = 0 ORDER BY uploaded_at DESC");
        $stmt->execute([$user_id, $selected_folder_id]);
    }
} else {
    if ($search) {
        $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND is_deleted = 0 AND file_name LIKE ? ORDER BY uploaded_at DESC");
        $stmt->execute([$user_id, "%$search%"]);
    } else {
        $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND is_deleted = 0 ORDER BY uploaded_at DESC");
        $stmt->execute([$user_id]);
    }
}
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_file'])) {
    $folder_id = intval($_POST['folder_id'] ?? 0);
    $is_shared = isset($_POST['is_file_shared']) ? 1 : 0;
    $shared_with = isset($_POST['file_shared_with']) ? json_encode($_POST['file_shared_with']) : null;

    foreach ($_FILES['user_files']['tmp_name'] as $i => $tmp_name) {
        if (!empty($tmp_name)) {
            $name = basename($_FILES['user_files']['name'][$i]);
            $size = $_FILES['user_files']['size'][$i];
            $type = mime_content_type($tmp_name);
            $dest = '../../uploads/files/' . uniqid() . '_' . $name;
            if (move_uploaded_file($tmp_name, $dest)) {
                $stmt = $conn->prepare("INSERT INTO tbl_files (user_id, user_type, file_name, file_type, file_size, file_path, folder_id, is_shared, shared_with, uploaded_at, is_deleted) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 0)");
                $stmt->execute([
                    $user_id,
                    $user_type,
                    $name,
                    $type,
                    $size,
                    $dest,
                    $folder_id ?: null,
                    $is_shared,
                    $shared_with
                ]);
            }
        }
    }
    http_response_code(200);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Folder Files - IT Department</title>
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
        .file-item {
            background: #fff;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(60, 72, 88, 0.06);
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
        }

        .file-item:hover {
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

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 40;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .folder-sidebar {
            position: fixed;
            top: 0;
            right: 0;
            width: 400px;
            height: 100vh;
            background: white;
            z-index: 50;
            transform: translateX(100%);
            transition: transform 0.3s ease;
            overflow-y: auto;
        }

        .folder-sidebar.open {
            transform: translateX(0);
        }

        @media (max-width: 640px) {
            .folder-sidebar {
                width: 100vw;
            }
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
                        $folder_title = 'All Files';
                        if ($selected_folder_id) {
                            $stmt = $conn->prepare("SELECT folder_name FROM tbl_folders WHERE id = ? AND user_id = ?");
                            $stmt->execute([$selected_folder_id, $user_id]);
                            $folder_name = $stmt->fetchColumn();
                            $folder_title = $folder_name ?: 'Folder Files';
                        }
                        
                        $file_count = count($files);
                        $subtitle = $file_count . ' files';
                        if ($search) {
                            $subtitle .= ' matching "' . htmlspecialchars($search) . '"';
                        }
                        
                        $hero_title = $folder_title;
                        $hero_subtitle = $subtitle;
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
                            <div class="flex flex-col sm:flex-row gap-3 flex-1">
                                <form method="get" class="flex gap-2 flex-1">
                                    <select name="folder_id" class="form-select rounded-lg border-slate-300" onchange="this.form.submit()">
                                        <option value="">All Folders</option>
                                        <?php foreach ($folders as $folder): ?>
                                            <option value="<?= $folder['id'] ?>" <?= $selected_folder_id == $folder['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($folder['folder_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="search" placeholder="Search files..." 
                                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                                           class="form-control rounded-lg border-slate-300 flex-1">
                                    <button type="submit" class="btn btn-success rounded-lg">
                                        <i class="fa fa-search"></i>
                                    </button>
                                </form>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <?php if ($selected_folder_id): ?>
                                    <button class="btn btn-outline-success rounded-lg" data-bs-toggle="modal" data-bs-target="#addFilesModal">
                                        <i class="fa fa-upload me-1"></i> Add Files
                                    </button>
                                <?php endif; ?>
                                
                                <div class="flex rounded-lg border border-slate-300 overflow-hidden">
                                    <button type="button" class="view-toggle-btn active" data-view="list" id="listViewBtn">
                                        <i class="fa fa-list"></i>
                                    </button>
                                    <button type="button" class="view-toggle-btn" data-view="grid" id="gridViewBtn">
                                        <i class="fa fa-th"></i>
                                    </button>
                                </div>

                                <?php if ($selected_folder_id): ?>
                                    <button class="btn btn-outline-info rounded-full w-10 h-10 p-0" onclick="openSidebar(<?= $selected_folder_id ?>)">
                                        <i class="fa fa-info"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- List View -->
                    <div id="listView" class="view-section">
                        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-slate-50 border-b border-slate-200">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                                                <input type="checkbox" onclick="toggleAll(this)" class="rounded border-slate-300">
                                            </th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">File Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Size</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Shared With</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Modified</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-slate-200">
                                        <?php foreach ($files as $file): ?>
                                            <tr class="hover:bg-slate-50">
                                                <td class="px-6 py-4">
                                                    <input type="checkbox" class="rounded border-slate-300">
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center">
                                                        <div class="file-icon bg-blue-100 text-blue-600 mr-3">
                                                            <?php
                                                            $ext = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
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
                                                        <div>
                                                            <div class="font-medium text-slate-900"><?= htmlspecialchars($file['file_name']) ?></div>
                                                            <div class="text-sm text-slate-500"><?= strtoupper($ext) ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-slate-600"><?= formatSize($file['file_size']) ?></td>
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center">
                                                        <?= renderAvatars($file['shared_with']) ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-slate-600"><?= date('M j, Y', strtotime($file['uploaded_at'])) ?></td>
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center gap-2">
                                                        <a href="process/process_download_files.php?file=<?= urlencode(basename($file['file_path'])) ?>" 
                                                           class="text-emerald-600 hover:text-emerald-700">
                                                            <i class="fa fa-download"></i>
                                                        </a>
                                                        <button onclick="confirmDeleteFile(<?= $file['id'] ?>)" 
                                                                class="text-red-500 hover:text-red-700">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($files)): ?>
                                            <tr>
                                                <td colspan="6" class="px-6 py-8 text-center text-slate-500">
                                                    <i class="fa fa-folder-open text-4xl mb-4 block"></i>
                                                    No files found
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
                            <?php foreach ($files as $file): ?>
                                <div class="file-item text-center">
                                    <div class="file-icon bg-blue-100 text-blue-600 mx-auto mb-3">
                                        <?php
                                        $ext = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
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
                                    <div class="font-medium text-slate-900 mb-1 truncate"><?= htmlspecialchars($file['file_name']) ?></div>
                                    <div class="text-sm text-slate-500 mb-2"><?= formatSize($file['file_size']) ?></div>
                                    <div class="flex justify-center mb-3">
                                        <?= renderAvatars($file['shared_with']) ?>
                                    </div>
                                    <div class="text-xs text-slate-400 mb-3"><?= date('M j, Y', strtotime($file['uploaded_at'])) ?></div>
                                    <div class="flex justify-center gap-2">
                                        <a href="process/process_download_files.php?file=<?= urlencode(basename($file['file_path'])) ?>" 
                                           class="btn btn-sm btn-outline-success">
                                            <i class="fa fa-download"></i>
                                        </a>
                                        <button onclick="confirmDeleteFile(<?= $file['id'] ?>)" 
                                                class="btn btn-sm btn-outline-danger">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($files)): ?>
                                <div class="col-span-full text-center py-12 text-slate-500">
                                    <i class="fa fa-folder-open text-6xl mb-4"></i>
                                    <p class="text-lg">No files found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                </div>
            </main>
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
                            <label class="form-label">Select Folder:</label>
                            <select class="form-control" name="folder_id">
                                <option value="">No Folder (Private)</option>
                                <?php foreach ($folders as $folder): ?>
                                    <option value="<?= $folder['id'] ?>" <?= $selected_folder_id == $folder['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($folder['folder_name']) ?>
                                    </option>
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
                            <select class="form-control" name="file_shared_with[]" multiple>
                                <?php
                                $users = $conn->query("SELECT id, name FROM tbluser WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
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

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Folder Details Sidebar -->
    <div class="folder-sidebar" id="folderSidebar">
        <div class="p-6 border-b border-slate-200">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-slate-900" id="sidebarFolderName">Folder Details</h3>
                <button onclick="closeSidebar()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa fa-times text-xl"></i>
                </button>
            </div>
        </div>
        <div class="p-6">
            <div class="mb-6">
                <h4 class="font-medium text-slate-900 mb-2">Who has access</h4>
                <div id="sidebarFolderAvatars" class="flex items-center"></div>
            </div>
            <div class="mb-6">
                <h4 class="font-medium text-slate-900 mb-2">Folder details</h4>
                <div id="sidebarFolderDetails" class="text-sm text-slate-600 space-y-1"></div>
            </div>
            <div>
                <h4 class="font-medium text-slate-900 mb-2">Description</h4>
                <textarea class="form-control" id="sidebarFolderDescInput" placeholder="Add description" rows="3"></textarea>
            </div>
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

        // Toggle all checkboxes
        function toggleAll(checkbox) {
            document.querySelectorAll('#listView tbody input[type="checkbox"]').forEach(cb => {
                cb.checked = checkbox.checked;
            });
        }

        // File sharing toggle
        document.getElementById('is_file_shared').addEventListener('change', function() {
            document.getElementById('fileSharedUsersDiv').style.display = this.checked ? 'block' : 'none';
        });

        // Upload form
        document.getElementById('uploadForm').onsubmit = function(e) {
            e.preventDefault();
            const form = this;
            const formData = new FormData(form);
            const progressBar = document.getElementById('uploadProgressBar');
            const progressBarContainer = document.getElementById('uploadProgressBarContainer');
            
            progressBarContainer.style.display = 'block';
            progressBar.style.width = '0%';
            progressBar.textContent = '0%';

            const xhr = new XMLHttpRequest();
            xhr.upload.onprogress = function(e) {
                if (e.lengthComputable) {
                    const percent = Math.round((e.loaded / e.total) * 100);
                    progressBar.style.width = percent + '%';
                    progressBar.textContent = percent + '%';
                }
            };
            
            xhr.onload = function() {
                if (xhr.status == 200) {
                    progressBar.style.width = '100%';
                    progressBar.textContent = 'Upload complete!';
                    setTimeout(() => location.reload(), 1000);
                } else {
                    progressBar.style.width = '100%';
                    progressBar.textContent = 'Error!';
                }
            };
            
            xhr.open('POST', '');
            xhr.send(formData);
        };

        // Sidebar functions
        function openSidebar(folderId) {
            // Mock data - in real implementation, fetch from API
            document.getElementById('sidebarFolderName').textContent = 'Folder Details';
            document.getElementById('sidebarFolderAvatars').innerHTML = '<div class="text-sm text-slate-500">No shared users</div>';
            document.getElementById('sidebarFolderDetails').innerHTML = `
                <div>Type: Folder</div>
                <div>Location: /Files</div>
                <div>Owner: You</div>
                <div>Created: ${new Date().toLocaleDateString()}</div>
            `;
            
            document.getElementById('folderSidebar').classList.add('open');
            document.getElementById('sidebarOverlay').classList.add('active');
        }

        function closeSidebar() {
            document.getElementById('folderSidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('active');
        }

        // Close sidebar when clicking overlay
        document.getElementById('sidebarOverlay').addEventListener('click', closeSidebar);

        function confirmDeleteFile(fileId) {
            if (confirm('Are you sure you want to move this file to the recycle bin?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'file_manager.view.php';
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete_file_id';
                input.value = fileId;
                
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
