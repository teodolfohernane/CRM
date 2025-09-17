<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

require_once '../../config/db_connect.php';
include 'includes/header.php';

// Get filter value
$filter_date = $_GET['date'] ?? '';
$where = '';
$params = [];
if ($filter_date) {
    $where = 'WHERE DATE(uploaded_at) = ?';
    $params[] = $filter_date;
}
$stmt = $conn->prepare("SELECT * FROM tblfuel_reports $where ORDER BY uploaded_at DESC, id DESC");
$stmt->execute($params);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_docs = count($reports);
?>
<div class="max-w-3xl mx-auto mt-10">
    <a href="fuel.php" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Fuel
    </a>
    <div class="bg-white rounded-2xl shadow-xl p-8 mb-8">
        <h2 class="text-3xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-file-alt text-blue-500"></i> All Fuel Documents
        </h2>
        <!-- Summary Card -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-blue-50 rounded-xl p-4 shadow flex flex-col items-center">
                <div class="text-xs text-gray-500 mb-1">Total Documents</div>
                <div class="text-2xl font-bold text-blue-700"><?php echo $total_docs; ?></div>
            </div>
        </div>
        <!-- Filter -->
        <form method="get" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div>
                <label for="date" class="block text-sm font-medium text-gray-700">Date</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
            </div>
            <div class="flex items-end">
                <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                    <i class="fas fa-filter"></i>
                    <span>Filter</span>
                </button>
            </div>
        </form>
        <!-- List -->
        <div>
            <?php if (empty($reports)): ?>
                <div class="text-gray-400">No fuel documents uploaded yet.</div>
            <?php else: ?>
                <ul class="divide-y divide-gray-200">
                    <?php foreach ($reports as $report): ?>
                        <li class="py-2 flex items-center justify-between">
                            <div class="truncate">
                                <i class="fas fa-file-alt text-blue-500 mr-2"></i>
                                <a href="../../<?php echo htmlspecialchars($report['file_path']); ?>" target="_blank" class="text-blue-700 hover:underline"><?php echo htmlspecialchars($report['file_name']); ?></a>
                            </div>
                            <span class="text-xs text-gray-500 ml-2"><?php echo htmlspecialchars($report['uploaded_at']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>