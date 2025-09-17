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

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Restore folder and its files
    if (isset($_POST['restore_folder_id'])) {
        $fid = intval($_POST['restore_folder_id']);
        $stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 0 WHERE id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE folder_id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        header("Location: retrieval.view.php");
        exit();
    }
    
    // Permanently delete folder and its files
    if (isset($_POST['permanent_delete_folder_id'])) {
        $fid = intval($_POST['permanent_delete_folder_id']);
        $stmt = $conn->prepare("DELETE FROM tbl_files WHERE folder_id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("DELETE FROM tbl_folders WHERE id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        header("Location: retrieval.view.php");
        exit();
    }
    
    // Individual file restore
    if (isset($_POST['restore_file_id'])) {
        $fid = intval($_POST['restore_file_id']);
        $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE id = ? AND user_id = ?");
        $stmt->execute([$fid, $user_id]);
        $stmt = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_by = ?, restored_at = NOW() WHERE file_id = ? AND restored_at IS NULL");
        $stmt->execute([$user_id, $fid]);
        header("Location: retrieval.view.php");
        exit();
    }
    
    // Individual permanent file delete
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
    
    // Bulk operations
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
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0, deleted_at = NULL WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $stmt = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_by = ?, restored_at = NOW() WHERE id IN ($placeholders)");
        $stmt->execute(array_merge([$user_id], $log_ids));
        $conn->commit();
        header("Location: retrieval.view.php");
        exit();
    }
    
    if (isset($_POST['clear_all']) && $ids && $log_ids) {
        $conn->beginTransaction();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare("DELETE FROM tbl_files WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $stmt = $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE id IN ($placeholders)");
        $stmt->execute($log_ids);
        $conn->commit();
        header("Location: retrieval.view.php");
        exit();
    }
}

// Fetch deleted folders
$stmt = $conn->prepare("SELECT * FROM tbl_folders WHERE user_id = ? AND is_deleted = 1 ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$deleted_folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch deleted files with log info
$stmt = $conn->prepare("
    SELECT f.*, l.id AS log_id, l.deleted_at AS log_deleted_at, 
           deleter.name AS deleted_by_name
    FROM tbl_file_deletion_log l
    JOIN tbl_files f ON l.file_id = f.id
    LEFT JOIN tbluser deleter ON l.deleted_by = deleter.id
    WHERE f.user_id = ? AND f.is_deleted = 1
      AND l.restored_at IS NULL
      AND l.deleted_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ORDER BY l.deleted_at DESC
");
$stmt->execute([$user_id]);
$deleted_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center">
                        <a href="file_manager.view.php" class="text-blue-500 hover:text-blue-700 mr-4">
                            <i class="fas fa-arrow-left text-xl"></i>
                        </a>
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800 mb-2">
                                <i class="fas fa-trash-restore text-red-500 mr-3"></i>
                                Recycle Bin
                            </h1>
                            <p class="text-gray-600">Restore or permanently delete your files and folders</p>
                        </div>
                    </div>
                </div>

                <!-- Bulk Actions -->
                <?php if (!empty($deleted_files)): ?>
                <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Bulk Actions</h3>
                    <div class="flex space-x-4">
                        <form method="POST" class="inline">
                            <button type="submit" name="restore_all" onclick="return confirm('Restore all deleted files?')" 
                                    class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg transition-colors">
                                <i class="fas fa-undo mr-2"></i>
                                Restore All Files
                            </button>
                        </form>
                        <form method="POST" class="inline">
                            <button type="submit" name="clear_all" onclick="return confirm('Permanently delete all files? This action cannot be undone!')" 
                                    class="bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-lg transition-colors">
                                <i class="fas fa-trash mr-2"></i>
                                Clear All Files
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Deleted Folders Section -->
                <?php if (!empty($deleted_folders)): ?>
                <div class="mb-8">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Deleted Folders</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        <?php foreach ($deleted_folders as $folder): ?>
                        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-red-500">
                            <div class="flex items-center justify-between mb-3">
                                <?php if (strpos($folder['folder_icon'], 'fa-') === 0): ?>
                                    <i class="<?php echo htmlspecialchars($folder['folder_icon']); ?> text-2xl text-red-500"></i>
                                <?php else: ?>
                                    <img src="../../uploads/folder_icons/<?php echo htmlspecialchars($folder['folder_icon']); ?>" alt="Folder Icon" class="w-8 h-8 object-cover rounded">
                                <?php endif; ?>
                                <div class="flex space-x-1">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="restore_folder_id" value="<?php echo $folder['id']; ?>">
                                        <button type="submit" onclick="return confirm('Restore this folder and all its files?')" class="text-green-500 hover:text-green-700 transition-colors">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="permanent_delete_folder_id" value="<?php echo $folder['id']; ?>">
                                        <button type="submit" onclick="return confirm('Permanently delete this folder? This action cannot be undone!')" class="text-red-500 hover:text-red-700 transition-colors">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <h3 class="font-semibold text-gray-800 mb-1 truncate"><?php echo htmlspecialchars($folder['folder_name']); ?></h3>
                            <p class="text-xs text-gray-500">Created: <?php echo date('M j, Y', strtotime($folder['created_at'])); ?></p>
                            <?php if ($folder['is_shared']): ?>
                                <p class="text-xs text-blue-500 mt-1"><i class="fas fa-share"></i> Shared</p>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Deleted Files Section -->
                <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800">Deleted Files & Folders</h2>
                        <p class="text-sm text-gray-600 mt-1">Files are automatically deleted after 30 days</p>
                    </div>
                    
                    <?php if (!empty($deleted_files)): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deleted By</th>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deleted At</th>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($deleted_files as $file): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <i class="fas fa-file text-red-400 mr-3"></i>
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
                                        <?php echo htmlspecialchars($file['deleted_by_name'] ?? 'Unknown'); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M j, Y g:i A', strtotime($file['log_deleted_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="restore_file_id" value="<?php echo $file['id']; ?>">
                                                <button type="submit" onclick="return confirm('Restore this file?')" class="text-green-600 hover:text-green-900 transition-colors">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="permanent_delete_file_id" value="<?php echo $file['id']; ?>">
                                                <input type="hidden" name="log_id" value="<?php echo $file['log_id']; ?>">
                                                <button type="submit" onclick="return confirm('Permanently delete this file? This action cannot be undone!')" class="text-red-600 hover:text-red-900 transition-colors">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-12">
                        <i class="fas fa-trash text-6xl text-gray-300 mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">Recycle bin is empty</h3>
                        <p class="text-gray-500">Deleted files and folders will appear here</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Info Box -->
                <div class="mt-8 bg-blue-50 border border-blue-200 rounded-xl p-6">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-500 text-xl mr-4 mt-1"></i>
                        <div>
                            <h4 class="text-lg font-semibold text-blue-800 mb-2">Important Information</h4>
                            <ul class="text-sm text-blue-700 space-y-1">
                                <li>• Files in the recycle bin are automatically deleted after 30 days</li>
                                <li>• Restored files will return to their original location</li>
                                <li>• Permanent deletion cannot be undone</li>
                                <li>• Shared files will maintain their sharing settings when restored</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
