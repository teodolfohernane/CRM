<?php
session_start();
require_once 'config/db_connect.php';

// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}


$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

// Get selected folder
$selected_folder_id = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : null;

// Fetch folders for sidebar/filter
$stmt = $conn->prepare("SELECT id, folder_name FROM tbl_folders WHERE user_id = ? AND is_deleted = 0 ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch files for this folder (or all if no folder selected)
if ($selected_folder_id) {
    $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND folder_id = ? AND is_deleted = 0 ORDER BY uploaded_at DESC");
    $stmt->execute([$user_id, $selected_folder_id]);
} else {
    $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND is_deleted = 0 ORDER BY uploaded_at DESC");
    $stmt->execute([$user_id]);
}
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

$selected_folder_id = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : null;

// --- Search functionality ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch folders for sidebar/filter
$stmt = $conn->prepare("SELECT id, folder_name FROM tbl_folders WHERE user_id = ? AND is_deleted = 0 ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_file'])) {
    $folder_id = intval($_POST['folder_id'] ?? 0);
    $is_shared = isset($_POST['is_file_shared']) ? 1 : 0;
    $shared_with = isset($_POST['file_shared_with']) ? json_encode($_POST['file_shared_with']) : null;

    foreach ($_FILES['user_files']['tmp_name'] as $i => $tmp_name) {
        if (!empty($tmp_name)) {
            $name = basename($_FILES['user_files']['name'][$i]);
            $size = $_FILES['user_files']['size'][$i];
            $dest = '../../uploads/files/' . uniqid() . '_' . $name;
            if (move_uploaded_file($tmp_name, $dest)) {
                $stmt = $conn->prepare("INSERT INTO tbl_files (file_name, file_size, folder_id, user_id, shared_with, is_shared, uploaded_at, file_path, is_deleted) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, 0)");
                $stmt->execute([
                    $name,
                    $size,
                    $folder_id ?: null,
                    $user_id,
                    $shared_with,
                    $is_shared,
                    $dest
                ]);
            }
        }
    }
    http_response_code(200);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Files</title>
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

        .view-toggle.active,
        .view-toggle.btn-primary {
            background: #3b82f6 !important;
            color: #fff !important;
            border-color: #3b82f6 !important;
        }

        .card .btn-group .btn {
            min-width: 36px;
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="hero">
                    <h2>My Files</h2>
                    <p class="mb-0">Manage all your files</p>
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-md-7">
                    <form method="get" class="row g-2 align-items-center">
                        <div class="col-auto">
                            <select name="folder_id" class="form-select rounded-3 shadow-sm" style="min-width:180px;"
                                onchange="this.form.submit()">
                                <option value="">All Folders</option>
                                <?php foreach ($folders as $folder): ?>
                                    <option value="<?= $folder['id'] ?>" <?= $selected_folder_id == $folder['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($folder['folder_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto flex-grow-1">
                            <input type="text" class="form-control rounded-3 shadow-sm" name="search"
                                placeholder="Search files..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary px-4 rounded-3 shadow-sm">
                                <i class="fa fa-search me-1"></i> Search
                            </button>
                        </div>

                    </form>
                </div>
                <div class="col-md-5 text-end d-flex align-items-center justify-content-end gap-2">
                    <?php if ($selected_folder_id): ?>
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-3" data-bs-toggle="modal"
                            data-bs-target="#addFilesModal">
                            <i class="fa fa-upload me-1"></i> Add New File
                        </button>

                    <?php endif; ?>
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
                    <div class="card-header pb-0">
                        <h6>Files</h6>
                    </div>
                    <div class="card-body px-0 pt-0 pb-2">
                        <div class="table-responsive p-0">
                            <table class="table align-items-center mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center"><input type="checkbox" onclick="toggleAll(this)"></th>
                                        <th>File Name</th>
                                        <th>File Size</th>
                                        <th>User Permission</th>
                                        <th>Last Modified</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($files as $file): ?>
                                        <tr>
                                            <td class="align-middle text-center">
                                                <input type="checkbox">
                                            </td>
                                            <td class="filename-col align-middle">
                                                <i class="fa fa-file-alt text-primary me-2"></i>
                                                <?= htmlspecialchars($file['file_name']) ?>
                                            </td>
                                            <td class="align-middle"><?= formatSize($file['file_size']) ?></td>
                                            <td class="align-middle avatars"><?= renderAvatars($file['shared_with']) ?></td>
                                            <td class="align-middle"><?= date('Y/m/d', strtotime($file['uploaded_at'])) ?>
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group">
                                                    <a href="process/process_delete_file.php?id=<?= $file['id'] ?>"
                                                        class="btn btn-sm btn-danger" title="Delete"
                                                        onclick="return confirm('Delete this file?')">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($files)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No files found.</td>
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
                    <?php foreach ($files as $file): ?>
                        <div class="col-md-4 col-lg-3">
                            <div class="card shadow-sm h-100">
                                <div class="card-body d-flex flex-column align-items-center justify-content-center">
                                    <i class="fa fa-file-alt fa-3x text-primary mb-2"></i>
                                    <div class="fw-bold filename-col text-center mb-1">
                                        <?= htmlspecialchars($file['file_name']) ?>
                                    </div>
                                    <div class="text-muted mb-1"><?= formatSize($file['file_size']) ?></div>
                                    <div class="avatars mb-2"><?= renderAvatars($file['shared_with']) ?></div>
                                    <div class="small text-muted mb-2"><?= date('Y/m/d', strtotime($file['uploaded_at'])) ?>
                                    </div>
                                    <div class="btn-group">
                                        <a href="edit_file.php?id=<?= $file['id'] ?>" class="btn btn-sm btn-info"
                                            title="Edit">
                                            <i class="fas fa-pencil-alt"></i>
                                        </a>
                                        <a href="delete_file.php?id=<?= $file['id'] ?>" class="btn btn-sm btn-danger"
                                            title="Delete" onclick="return confirm('Delete this file?')">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($files)): ?>
                        <div class="col-12 text-center text-muted">No files found.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab View -->
            <div id="tabView" class="view-section" style="display:none;">
                <div class="card mb-4">
                    <div class="card-header pb-0">
                        <h6>Files (Tab View)</h6>
                    </div>
                    <div class="card-body px-0 pt-0 pb-2">
                        <div class="table-responsive p-0">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>File Name</th>
                                        <th>File Size</th>
                                        <th>User Permission</th>
                                        <th>Last Modified</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($files as $file): ?>
                                        <tr>
                                            <td>
                                                <i class="fa fa-file-alt text-primary me-2"></i>
                                                <?= htmlspecialchars($file['file_name']) ?>
                                            </td>
                                            <td><?= formatSize($file['file_size']) ?></td>
                                            <td class="avatars"><?= renderAvatars($file['shared_with']) ?></td>
                                            <td><?= date('Y/m/d', strtotime($file['uploaded_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($files)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No files found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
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
                                Storage
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
        <div class="modal fade" id="addFilesModal" tabindex="-1" aria-labelledby="addFilesModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="uploadForm" enctype="multipart/form-data" method="POST">
                        <div class="modal-header">
                            <h5 class="modal-title" id="addFilesModalLabel">Add New Files</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <!-- Folder selection (optional, like file_manager) -->
                            <label for="upload_folder_id" class="mb-1">Select Folder (optional):</label>
                            <select class="form-control mb-3" name="folder_id" id="upload_folder_id">
                                <option value="">No Folder (Private)</option>
                                <?php foreach ($folders as $folder): ?>
                                    <option value="<?= $folder['id'] ?>" <?= $selected_folder_id == $folder['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($folder['folder_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="file" class="form-control mb-3" name="user_files[]" multiple required
                                accept=".pdf,.jpg,.jpeg,.png,.gif,.mp4,.avi,.mov">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="is_file_shared"
                                    name="is_file_shared" value="1">
                                <label class="form-check-label" for="is_file_shared">Share your files with other
                                    user</label>
                            </div>
                            <div id="fileSharedUsersDiv" style="display:none;">
                                <label>Select users to share with:</label>
                                <select class="form-control mb-3" name="file_shared_with[]" id="file_shared_with"
                                    multiple>
                                    <?php
                                    $users = $conn->query("SELECT id, name FROM tbluser WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($users as $user) {
                                        echo '<option value="' . $user['id'] . '">' . htmlspecialchars($user['name']) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <input type="hidden" name="add_file" value="1">
                            <div class="progress mb-2" style="height: 20px; display:none;"
                                id="uploadProgressBarContainer">
                                <div class="progress-bar" id="uploadProgressBar" role="progressbar" style="width: 0%">0%
                                </div>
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
    </main>
    <script>

        document.getElementById('is_file_shared').addEventListener('change', function () {
            document.getElementById('fileSharedUsersDiv').style.display = this.checked ? 'block' : 'none';
        });

        // AJAX upload (optional, same as file_manager)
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
                    setTimeout(function () {
                        window.location.href = window.location.pathname; // Remove all query params
                    }, 1000);
                } else {
                    progressBar.style.width = '100%';
                    progressBar.textContent = 'Error!';
                }
            };
            xhr.open('POST', '');
            xhr.send(formData);
        };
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