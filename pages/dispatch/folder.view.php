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
        $avatars .= '<img src="' . htmlspecialchars($avatar) . '" alt="' . htmlspecialchars($user['name'] ?? 'User') . '" title="' . htmlspecialchars($user['name'] ?? 'User') . '" style="width:28px;height:28px;border-radius:50%;object-fit:cover;border:2px solid #fff;margin-right: -8px;">';
        $count++;
    }
    if (count($ids) > 3) {
        $avatars .= '<span style="margin-left:4px;font-size:13px;color:#555;">+' . (count($ids) - 3) . '</span>';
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
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Folder Files - Dispatch</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }

        .file-item {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 24px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            transition: all 0.3s ease;
            backdrop-filter: blur(8px);
        }

        .file-item:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 40px rgba(44, 62, 80, 0.16);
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
            background: rgba(255, 255, 255, 0.7);
            color: #4f5d75;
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
            background: rgba(255, 255, 255, 0.9);
            transform: translateY(-2px);
        }

        .view-toggle-btn.active:hover {
            background: linear-gradient(135deg, #2a76ef 0%, #3356de 100%);
        }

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

        .card {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            backdrop-filter: blur(8px);
            border: none;
        }

        .table {
            background: transparent;
        }

        .table th {
            background: rgba(255, 255, 255, 0.5);
            border: none;
            color: #232946;
            font-weight: 600;
        }

        .table td {
            border: none;
            color: #4f5d75;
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
                    <h1 class="h2">
                        <?php if ($selected_folder_id): ?>
                            <?php
                            $stmt = $conn->prepare("SELECT folder_name FROM tbl_folders WHERE id = ? AND user_id = ?");
                            $stmt->execute([$selected_folder_id, $user_id]);
                            $folder_name = $stmt->fetchColumn();
                            echo htmlspecialchars($folder_name ?: 'Folder Files');
                            ?>
                        <?php else: ?>
                            All Files
                        <?php endif; ?>
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" placeholder="Search files...">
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
                                        <div class="col-auto">
                                            <select name="folder_id" class="form-select" onchange="this.form.submit()">
                                                <option value="">All Folders</option>
                                                <?php foreach ($folders as $folder): ?>
                                                    <option value="<?= $folder['id'] ?>" <?= $selected_folder_id == $folder['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($folder['folder_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col">
                                            <input type="text" name="search" placeholder="Search files..." 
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
                                        <?php if ($selected_folder_id): ?>
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addFilesModal">
                                                <i class="fa fa-upload me-1"></i> Add Files
                                            </button>
                                        <?php endif; ?>
                                        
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
                        </div>
                    </div>
                </div>
            </div>

            <!-- List View -->
            <div id="listView" class="view-section">
                <div class="card">
                    <div class="card-header pb-0">
                        <h6>Files (<?= count($files) ?> total)</h6>
                    </div>
                    <div class="card-body px-0 pt-0 pb-2">
                        <div class="table-responsive p-0">
                            <table class="table align-items-center mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center"><input type="checkbox" onclick="toggleAll(this)"></th>
                                        <th>File Name</th>
                                        <th>File Size</th>
                                        <th>Shared With</th>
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
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center">
                                                    <?php
                                                    $ext = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
                                                    $icon = 'fa-file';
                                                    $color = 'text-secondary';
                                                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                                                        $icon = 'fa-image';
                                                        $color = 'text-primary';
                                                    } elseif ($ext === 'pdf') {
                                                        $icon = 'fa-file-pdf';
                                                        $color = 'text-danger';
                                                    } elseif (in_array($ext, ['mp4', 'avi', 'mov'])) {
                                                        $icon = 'fa-video';
                                                        $color = 'text-info';
                                                    } elseif (in_array($ext, ['doc', 'docx'])) {
                                                        $icon = 'fa-file-word';
                                                        $color = 'text-primary';
                                                    } elseif (in_array($ext, ['xls', 'xlsx'])) {
                                                        $icon = 'fa-file-excel';
                                                        $color = 'text-success';
                                                    }
                                                    ?>
                                                    <i class="fa <?= $icon ?> <?= $color ?> me-2"></i>
                                                    <span class="text-sm font-weight-bold"><?= htmlspecialchars($file['file_name']) ?></span>
                                                </div>
                                            </td>
                                            <td class="align-middle text-sm"><?= formatSize($file['file_size']) ?></td>
                                            <td class="align-middle"><?= renderAvatars($file['shared_with'] ?? '') ?></td>
                                            <td class="align-middle text-sm"><?= date('M j, Y', strtotime($file['uploaded_at'])) ?></td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group">
                                                    <a href="process/process_download_files.php?file=<?= urlencode(basename($file['file_path'])) ?>" 
                                                       class="btn btn-sm btn-outline-primary" title="Download">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                    <button onclick="confirmDeleteFile(<?= $file['id'] ?>)" 
                                                            class="btn btn-sm btn-outline-danger" title="Delete">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($files)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                <i class="fa fa-folder-open fa-3x mb-3 d-block"></i>
                                                No files found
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
                    <?php foreach ($files as $file): ?>
                        <div class="col-md-4 col-lg-3">
                            <div class="file-item text-center">
                                <div class="file-icon bg-light text-primary mx-auto mb-3">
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
                                <div class="font-weight-bold text-sm mb-1"><?= htmlspecialchars($file['file_name']) ?></div>
                                <div class="text-muted text-xs mb-2"><?= formatSize($file['file_size']) ?></div>
                                <div class="mb-3"><?= renderAvatars($file['shared_with'] ?? '') ?></div>
                                <div class="text-xs text-muted mb-3"><?= date('M j, Y', strtotime($file['uploaded_at'])) ?></div>
                                <div class="btn-group">
                                    <a href="process/process_download_files.php?file=<?= urlencode(basename($file['file_path'])) ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <button onclick="confirmDeleteFile(<?= $file['id'] ?>)" 
                                            class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($files)): ?>
                        <div class="col-12 text-center text-muted py-5">
                            <i class="fa fa-folder-open fa-4x mb-4"></i>
                            <p class="h5">No files found</p>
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
                                Asset Transport - Folder Files
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>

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
            </main>
        </div>
    </div>
</body>
</html>
