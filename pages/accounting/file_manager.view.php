<?php
require_once '../../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication check
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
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
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['permanent_delete_folder_id']) && is_admin()) {
    $folder_id = intval($_POST['permanent_delete_folder_id']);
    $stmt = $conn->prepare("DELETE FROM tbl_folders WHERE id = ? AND user_id = ?");
    $stmt->execute([$folder_id, $user_id]);
    $stmt = $conn->prepare("DELETE FROM tbl_files WHERE folder_id = ? AND user_id = ?");
    $stmt->execute([$folder_id, $user_id]);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['soft_delete_file_id'])) {
    $file_id = intval($_POST['soft_delete_file_id']);
    $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 1, deleted_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->execute([$file_id, $user_id]);
    $stmt = $conn->prepare("INSERT INTO tbl_file_deletion_log (file_id, deleted_by, deleted_at) VALUES (?, ?, NOW())");
    $stmt->execute([$file_id, $user_id]);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['soft_delete_folder_id'])) {
    $folder_id = intval($_POST['soft_delete_folder_id']);
    $stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$folder_id, $user_id]);
    $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 1, deleted_at = NOW() WHERE folder_id = ? AND user_id = ?");
    $stmt->execute([$folder_id, $user_id]);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['files'])) {
    $folder_id = isset($_POST['folder_id']) ? intval($_POST['folder_id']) : null;
    $is_shared = isset($_POST['is_shared']) ? intval($_POST['is_shared']) : 0;
    $shared_with = ($is_shared && isset($_POST['shared_with'])) ? json_encode($_POST['shared_with']) : null;

    foreach ($_FILES['files']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['files']['error'][$key] === UPLOAD_ERR_OK) {
            $original_name = $_FILES['files']['name'][$key];
            $file_size = $_FILES['files']['size'][$key];
            $file_type = $_FILES['files']['type'][$key];
            $unique_name = uniqid() . '_' . basename($original_name);
            
            $upload_dir = __DIR__ . '/../../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $target_path = $upload_dir . $unique_name;
            
            if (move_uploaded_file($tmp_name, $target_path)) {
                $stmt = $conn->prepare("INSERT INTO tbl_files (user_id, user_type, folder_id, file_name, file_path, file_size, file_type, is_shared, shared_with, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$user_id, $user_type, $folder_id, $original_name, $unique_name, $file_size, $file_type, $is_shared, $shared_with]);
            }
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch folders
$stmt = $conn->prepare("SELECT * FROM tbl_folders WHERE user_id = ? AND is_deleted = 0 ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch users for sharing
$stmt = $conn->prepare("SELECT id, name, user_type FROM tbluser WHERE id != ? ORDER BY name");
$stmt->execute([$user_id]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate storage usage
$stmt = $conn->prepare("SELECT SUM(file_size) as total_size FROM tbl_files WHERE user_id = ? AND is_deleted = 0");
$stmt->execute([$user_id]);
$storage_result = $stmt->fetch(PDO::FETCH_ASSOC);
$used_storage = $storage_result['total_size'] ?? 0;
$storage_limit = 5 * 1024 * 1024 * 1024; // 5GB limit
$storage_percentage = ($used_storage / $storage_limit) * 100;

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
?>

<?php include 'includes/header.php'; ?>

<body class="bg-gradient-to-br from-gray-100 to-gray-200 min-h-screen">
    <div class="flex">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="flex-1 ml-16 p-8">
            <div class="max-w-7xl mx-auto">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">File Manager</h1>
                    <p class="text-gray-600">Manage your files and folders</p>
                </div>

                <!-- Storage Usage -->
                <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Storage Usage</h3>
                        <span class="text-sm text-gray-600"><?php echo formatFileSize($used_storage); ?> / <?php echo formatFileSize($storage_limit); ?></span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-3">
                        <div class="bg-gradient-to-r from-blue-500 to-purple-600 h-3 rounded-full transition-all duration-300" style="width: <?php echo min($storage_percentage, 100); ?>%"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2"><?php echo number_format($storage_percentage, 1); ?>% used</p>
                </div>

                <!-- Quick Actions -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <button onclick="openUploadModal()" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white p-6 rounded-xl shadow-lg transition-all duration-300 transform hover:scale-105">
                        <i class="fas fa-upload text-2xl mb-3"></i>
                        <h3 class="text-lg font-semibold mb-2">Upload Files</h3>
                        <p class="text-sm opacity-90">Add new files to your storage</p>
                    </button>
                    
                    <button onclick="openFolderModal()" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white p-6 rounded-xl shadow-lg transition-all duration-300 transform hover:scale-105">
                        <i class="fas fa-folder-plus text-2xl mb-3"></i>
                        <h3 class="text-lg font-semibold mb-2">New Folder</h3>
                        <p class="text-sm opacity-90">Create a new folder</p>
                    </button>
                    
                    <a href="retrieval.view.php" class="bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white p-6 rounded-xl shadow-lg transition-all duration-300 transform hover:scale-105 text-center">
                        <i class="fas fa-trash-restore text-2xl mb-3"></i>
                        <h3 class="text-lg font-semibold mb-2">Recycle Bin</h3>
                        <p class="text-sm opacity-90">Restore deleted files</p>
                    </a>
                </div>

                <!-- Folders Section -->
                <?php if (!empty($folders)): ?>
                <div class="mb-8">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Folders</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        <?php foreach ($folders as $folder): ?>
                        <div class="bg-white rounded-xl shadow-lg p-4 hover:shadow-xl transition-all duration-300 transform hover:scale-105">
                            <div class="flex items-center justify-between mb-3">
                                <?php if (strpos($folder['folder_icon'], 'fa-') === 0): ?>
                                    <i class="<?php echo htmlspecialchars($folder['folder_icon']); ?> text-2xl text-blue-500"></i>
                                <?php else: ?>
                                    <img src="../../uploads/folder_icons/<?php echo htmlspecialchars($folder['folder_icon']); ?>" alt="Folder Icon" class="w-8 h-8 object-cover rounded">
                                <?php endif; ?>
                                <div class="flex space-x-1">
                                    <button onclick="editFolder(<?php echo $folder['id']; ?>, '<?php echo addslashes($folder['folder_name']); ?>', '<?php echo $folder['folder_icon']; ?>', <?php echo $folder['is_shared']; ?>, '<?php echo addslashes($folder['shared_with'] ?? ''); ?>')" class="text-gray-500 hover:text-blue-500 transition-colors">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="deleteFolder(<?php echo $folder['id']; ?>)" class="text-gray-500 hover:text-red-500 transition-colors">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <a href="folder.view.php?id=<?php echo $folder['id']; ?>" class="block">
                                <h3 class="font-semibold text-gray-800 mb-1 truncate"><?php echo htmlspecialchars($folder['folder_name']); ?></h3>
                                <p class="text-xs text-gray-500">Created: <?php echo date('M j, Y', strtotime($folder['created_at'])); ?></p>
                                <?php if ($folder['is_shared']): ?>
                                    <p class="text-xs text-blue-500 mt-1"><i class="fas fa-share"></i> Shared</p>
                                <?php endif; ?>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Recent Files Section -->
                <?php if (!empty($files)): ?>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Recent Files</h2>
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Uploaded</th>
                                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($files as $file): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <i class="fas fa-file text-gray-400 mr-3"></i>
                                                <div>
                                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($file['file_name']); ?></div>
                                                    <?php if ($file['is_shared']): ?>
                                                        <div class="text-xs text-blue-500"><i class="fas fa-share"></i> Shared</div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo formatFileSize($file['file_size']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo htmlspecialchars($file['file_type']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo date('M j, Y g:i A', strtotime($file['uploaded_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <a href="process/process_download_files.php?file_id=<?php echo $file['id']; ?>" class="text-blue-600 hover:text-blue-900 transition-colors">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                <button onclick="deleteFile(<?php echo $file['id']; ?>)" class="text-red-600 hover:text-red-900 transition-colors">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center py-12">
                    <i class="fas fa-folder-open text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No files yet</h3>
                    <p class="text-gray-500 mb-6">Start by uploading your first file or creating a folder</p>
                    <button onclick="openUploadModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition-colors">
                        Upload Files
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upload Modal -->
    <div id="uploadModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Upload Files</h3>
                <button onclick="closeUploadModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Files</label>
                    <input type="file" name="files[]" multiple required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Folder (Optional)</label>
                    <select name="folder_id" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Root Directory</option>
                        <?php foreach ($folders as $folder): ?>
                            <option value="<?php echo $folder['id']; ?>"><?php echo htmlspecialchars($folder['folder_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_shared" value="1" class="mr-2">
                        <span class="text-sm text-gray-700">Share with others</span>
                    </label>
                </div>
                <div id="shareOptions" class="mb-4 hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select users to share with:</label>
                    <div class="max-h-32 overflow-y-auto border border-gray-300 rounded-lg p-2">
                        <?php foreach ($users as $user): ?>
                            <label class="flex items-center mb-1">
                                <input type="checkbox" name="shared_with[]" value="<?php echo $user['id']; ?>" class="mr-2">
                                <span class="text-sm"><?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['user_type']); ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="flex space-x-3">
                    <button type="button" onclick="closeUploadModal()" class="flex-1 bg-gray-300 text-gray-700 py-3 rounded-lg hover:bg-gray-400 transition-colors">Cancel</button>
                    <button type="submit" class="flex-1 bg-blue-500 text-white py-3 rounded-lg hover:bg-blue-600 transition-colors">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Folder Modal -->
    <div id="folderModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold" id="folderModalTitle">Create New Folder</h3>
                <button onclick="closeFolderModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data" id="folderForm">
                <input type="hidden" name="edit_folder_id" id="editFolderId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Folder Name</label>
                    <input type="text" name="folder_name" id="folderName" required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Icon</label>
                    <select name="folder_icon" id="folderIcon" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="fa-folder">📁 Default Folder</option>
                        <option value="fa-folder-open">📂 Open Folder</option>
                        <option value="fa-briefcase">💼 Business</option>
                        <option value="fa-home">🏠 Home</option>
                        <option value="fa-heart">❤️ Personal</option>
                        <option value="fa-star">⭐ Important</option>
                        <option value="upload">Upload Custom Icon</option>
                    </select>
                </div>
                <div id="customIconUpload" class="mb-4 hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Upload Icon</label>
                    <input type="file" name="folder_icon_file" accept="image/*" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="mb-4">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_shared" value="1" id="folderShared" class="mr-2">
                        <span class="text-sm text-gray-700">Share with others</span>
                    </label>
                </div>
                <div id="folderShareOptions" class="mb-4 hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select users to share with:</label>
                    <div class="max-h-32 overflow-y-auto border border-gray-300 rounded-lg p-2">
                        <?php foreach ($users as $user): ?>
                            <label class="flex items-center mb-1">
                                <input type="checkbox" name="shared_with[]" value="<?php echo $user['id']; ?>" class="mr-2">
                                <span class="text-sm"><?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['user_type']); ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="flex space-x-3">
                    <button type="button" onclick="closeFolderModal()" class="flex-1 bg-gray-300 text-gray-700 py-3 rounded-lg hover:bg-gray-400 transition-colors">Cancel</button>
                    <button type="submit" name="add_folder" id="folderSubmitBtn" class="flex-1 bg-green-500 text-white py-3 rounded-lg hover:bg-green-600 transition-colors">Create</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openUploadModal() {
            document.getElementById('uploadModal').classList.remove('hidden');
        }

        function closeUploadModal() {
            document.getElementById('uploadModal').classList.add('hidden');
        }

        function openFolderModal() {
            document.getElementById('folderModal').classList.remove('hidden');
            document.getElementById('folderModalTitle').textContent = 'Create New Folder';
            document.getElementById('folderForm').reset();
            document.getElementById('editFolderId').value = '';
            document.getElementById('folderSubmitBtn').textContent = 'Create';
            document.getElementById('folderSubmitBtn').name = 'add_folder';
        }

        function closeFolderModal() {
            document.getElementById('folderModal').classList.add('hidden');
        }

        function editFolder(id, name, icon, isShared, sharedWith) {
            document.getElementById('folderModal').classList.remove('hidden');
            document.getElementById('folderModalTitle').textContent = 'Edit Folder';
            document.getElementById('editFolderId').value = id;
            document.getElementById('folderName').value = name;
            document.getElementById('folderIcon').value = icon;
            document.getElementById('folderShared').checked = isShared == 1;
            document.getElementById('folderSubmitBtn').textContent = 'Update';
            document.getElementById('folderSubmitBtn').name = 'edit_folder';
            
            if (isShared) {
                document.getElementById('folderShareOptions').classList.remove('hidden');
                try {
                    const shared = JSON.parse(sharedWith);
                    document.querySelectorAll('#folderShareOptions input[type="checkbox"]').forEach(cb => {
                        cb.checked = shared.includes(cb.value);
                    });
                } catch (e) {}
            }
        }

        function deleteFile(fileId) {
            if (confirm('Are you sure you want to delete this file?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="soft_delete_file_id" value="' + fileId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteFolder(folderId) {
            if (confirm('Are you sure you want to delete this folder and all its contents?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="soft_delete_folder_id" value="' + folderId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Show/hide sharing options
        document.querySelector('input[name="is_shared"]').addEventListener('change', function() {
            const shareOptions = document.getElementById('shareOptions');
            if (this.checked) {
                shareOptions.classList.remove('hidden');
            } else {
                shareOptions.classList.add('hidden');
            }
        });

        document.getElementById('folderShared').addEventListener('change', function() {
            const shareOptions = document.getElementById('folderShareOptions');
            if (this.checked) {
                shareOptions.classList.remove('hidden');
            } else {
                shareOptions.classList.add('hidden');
            }
        });

        // Show/hide custom icon upload
        document.getElementById('folderIcon').addEventListener('change', function() {
            const customUpload = document.getElementById('customIconUpload');
            if (this.value === 'upload') {
                customUpload.classList.remove('hidden');
            } else {
                customUpload.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
