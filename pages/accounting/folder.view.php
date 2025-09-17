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

// Get folder ID from URL
$folder_id = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$folder_id) {
    header("Location: file_manager.view.php");
    exit();
}

// Fetch folder details
$stmt = $conn->prepare("SELECT * FROM tbl_folders WHERE id = ? AND user_id = ? AND is_deleted = 0");
$stmt->execute([$folder_id, $user_id]);
$folder = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$folder) {
    header("Location: file_manager.view.php");
    exit();
}

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch files in this folder
if ($search) {
    $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND folder_id = ? AND is_deleted = 0 AND file_name LIKE ? ORDER BY uploaded_at DESC");
    $stmt->execute([$user_id, $folder_id, '%' . $search . '%']);
} else {
    $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE user_id = ? AND folder_id = ? AND is_deleted = 0 ORDER BY uploaded_at DESC");
    $stmt->execute([$user_id, $folder_id]);
}
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['files'])) {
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
    header("Location: folder.view.php?id=" . $folder_id);
    exit;
}

// Handle file deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['soft_delete_file_id'])) {
    $file_id = intval($_POST['soft_delete_file_id']);
    $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 1, deleted_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->execute([$file_id, $user_id]);
    $stmt = $conn->prepare("INSERT INTO tbl_file_deletion_log (file_id, deleted_by, deleted_at) VALUES (?, ?, NOW())");
    $stmt->execute([$file_id, $user_id]);
    header("Location: folder.view.php?id=" . $folder_id);
    exit;
}

// Fetch users for sharing
$stmt = $conn->prepare("SELECT id, name, user_type FROM tbluser WHERE id != ? ORDER BY name");
$stmt->execute([$user_id]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        
        <div class="flex-1 ml-64 p-8">
            <div class="max-w-7xl mx-auto">
                <!-- Header -->
                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center">
                        <a href="file_manager.view.php" class="text-blue-500 hover:text-blue-700 mr-4">
                            <i class="fas fa-arrow-left text-xl"></i>
                        </a>
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800 mb-2">
                                <?php if (strpos($folder['folder_icon'], 'fa-') === 0): ?>
                                    <i class="<?php echo htmlspecialchars($folder['folder_icon']); ?> text-blue-500 mr-3"></i>
                                <?php else: ?>
                                    <img src="../../uploads/folder_icons/<?php echo htmlspecialchars($folder['folder_icon']); ?>" alt="Folder Icon" class="w-8 h-8 object-cover rounded inline mr-3">
                                <?php endif; ?>
                                <?php echo htmlspecialchars($folder['folder_name']); ?>
                            </h1>
                            <p class="text-gray-600">
                                Created: <?php echo date('M j, Y g:i A', strtotime($folder['created_at'])); ?>
                                <?php if ($folder['is_shared']): ?>
                                    <span class="ml-4 text-blue-500"><i class="fas fa-share"></i> Shared</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <button onclick="openUploadModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition-colors">
                        <i class="fas fa-upload mr-2"></i>
                        Upload Files
                    </button>
                </div>

                <!-- Search Bar -->
                <div class="mb-6">
                    <form method="GET" class="flex">
                        <input type="hidden" name="id" value="<?php echo $folder_id; ?>">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Search files in this folder..." 
                               class="flex-1 p-3 border border-gray-300 rounded-l-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-r-lg transition-colors">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                    <?php if ($search): ?>
                        <div class="mt-2">
                            <span class="text-sm text-gray-600">Search results for: "<?php echo htmlspecialchars($search); ?>"</span>
                            <a href="folder.view.php?id=<?php echo $folder_id; ?>" class="ml-2 text-blue-500 hover:text-blue-700 text-sm">Clear search</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Files Grid/List -->
                <?php if (!empty($files)): ?>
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
                <?php else: ?>
                <div class="text-center py-12">
                    <i class="fas fa-file text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No files in this folder</h3>
                    <p class="text-gray-500 mb-6">Start by uploading your first file to this folder</p>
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
                <h3 class="text-lg font-semibold">Upload Files to Folder</h3>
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

    <script>
        function openUploadModal() {
            document.getElementById('uploadModal').classList.remove('hidden');
        }

        function closeUploadModal() {
            document.getElementById('uploadModal').classList.add('hidden');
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

        // Show/hide sharing options
        document.querySelector('input[name="is_shared"]').addEventListener('change', function() {
            const shareOptions = document.getElementById('shareOptions');
            if (this.checked) {
                shareOptions.classList.remove('hidden');
            } else {
                shareOptions.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
